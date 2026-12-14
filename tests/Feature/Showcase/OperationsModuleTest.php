<?php

use App\Events\ReportCreated;
use App\Livewire\Dashboard\Stats\Stats;
use App\Livewire\Reports\ReportIndex;
use App\Livewire\Support\SupportList;
use App\Models\Activity;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Profile;
use App\Models\Report;
use App\Models\SubscriptionPlan;
use App\Models\Support;
use App\Models\User;
use App\Notifications\TicketCreated;
use App\Notifications\UserRegistered;
use Carbon\CarbonImmutable;
use Database\Seeders\Showcase\Modules\OperationsModule;
use Database\Seeders\Showcase\Modules\UsersModule;
use Database\Seeders\Showcase\ShowcaseContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    Http::fake(['*' => Http::response('', 404)]);
});

function opsContext(): ShowcaseContext
{
    return new ShowcaseContext(CarbonImmutable::parse('2026-12-14 15:00:00'));
}

/**
 * Prepara o banco como o comando deixaria antes do módulo: dono, usuários demo, planos reais, e alguns alvos do
 * feed/atividades (como os outros módulos criam). Devolve o contexto.
 */
function opsPrepare(bool $plans = true, bool $targets = true, bool $owner = true): ShowcaseContext
{
    config(['app.super_admin_email' => 'dono@example.com']);
    if ($owner) {
        $user = User::factory()->create(['email' => 'dono@example.com', 'email_verified_at' => now()]);
        Profile::create(['user_id' => $user->id, 'role' => 'admin', 'plan' => 'free']);
    }
    if ($plans) {
        SubscriptionPlan::create(['name' => 'Premium Mensal', 'slug' => 'premium-monthly', 'stripe_plan_id' => 'price_test_m', 'price' => 1990, 'currency' => 'BRL', 'billing_period' => 'monthly', 'is_active' => true]);
        SubscriptionPlan::create(['name' => 'Premium Anual', 'slug' => 'premium-yearly', 'stripe_plan_id' => 'price_test_y', 'price' => 17900, 'currency' => 'BRL', 'billing_period' => 'yearly', 'is_active' => true]);
    }

    $ctx = opsContext();
    $ctx->beginModule('users');
    (new UsersModule)->run($ctx);

    if ($targets) {
        $ctx->beginModule('feed');
        $slugs = ['mariana.alves', 'rafael.moreira', 'camila.duarte', 'lucas.pimentel', 'thiago.cavalcanti', 'juliana.menezes', 'felipe.araujo', 'larissa.fontes', 'gustavo.ferraz', 'rodrigo.teixeira'];
        foreach ($slugs as $i => $slug) {
            $author = $ctx->user($slug);
            $at = $ctx->daysAgo(30 - $i, 9);
            $post = new Post(['user_id' => $author->id, 'content' => 'Treino de hoje '.$i, 'privacy' => 'public', 'feed_type' => 'personal']);
            $post->forceFill(['created_at' => $at, 'updated_at' => $at])->save();
            $ctx->track($post, extra: $i < 6 ? ['reportable' => true] : []);

            $comment = new Comment(['user_id' => $author->id, 'body' => 'Comentário '.$i, 'commentable_id' => $post->id, 'commentable_type' => Post::class]);
            $comment->forceFill(['created_at' => $at->addHour(), 'updated_at' => $at->addHour()])->save();
            $ctx->track($comment, extra: $i < 4 ? ['reportable' => true] : []);
        }

        $ctx->beginModule('activities');
        $activity = Activity::factory()->create(['user_id' => $ctx->user('bruno.salgado')->id, 'privacy' => 'public']);
        $ctx->track($activity);
    }

    return $ctx;
}

function opsRun(ShowcaseContext $ctx): void
{
    $ctx->beginModule('operations');
    (new OperationsModule)->run($ctx);
}

function opsCounts(): array
{
    $counts = [];
    foreach (DB::select("select name from sqlite_master where type = 'table' and name not like 'sqlite_%' order by name") as $table) {
        $counts[$table->name] = DB::table($table->name)->count();
    }

    return $counts;
}

test('the module is named operations and depends on users, feed and activities', function () {
    $module = new OperationsModule;

    expect($module->name())->toBe('operations')
        ->and($module->dependsOn())->toBe(['users', 'feed', 'activities']);
});

test('support tickets are realistic and the SLA is coherent', function () {
    $ctx = opsPrepare();
    opsRun($ctx);
    $now = $ctx->now();
    $staffIds = [User::where('email', 'dono@example.com')->value('id')];

    $tickets = Support::with(['replies', 'user'])->get();
    expect($tickets)->toHaveCount(18)
        ->and($tickets->pluck('status')->unique()->sort()->values()->all())->toBe(['closed', 'open', 'pending', 'resolved'])
        ->and($tickets->pluck('priority')->unique()->sort()->values()->all())->toBe(['high', 'low', 'medium'])
        ->and($tickets->pluck('ticket_id')->unique())->toHaveCount(18);

    foreach ($tickets as $ticket) {
        expect($ticket->user->email)->toEndWith('@demo.example.com')
            ->and($ticket->ticket_id)->toMatch('/^TICKET-[0-9A-F]{13}$/')
            ->and($ticket->created_at->between($now->subDays(45), $now))->toBeTrue()
            ->and($ticket->created_at->greaterThan($ticket->user->created_at))->toBeTrue()
            ->and($ticket->message)->not->toContain('lorem');

        $replies = $ticket->replies->sortBy('created_at')->values();
        $last = $replies->last();
        expect($ticket->updated_at->equalTo($last?->created_at ?? $ticket->created_at))->toBeTrue();

        $previous = $ticket->created_at;
        foreach ($replies as $reply) {
            expect($reply->created_at->greaterThanOrEqualTo($previous))->toBeTrue()
                ->and($reply->created_at->lessThanOrEqualTo($now))->toBeTrue();
            $previous = $reply->created_at;
        }

        $staffReplies = $replies->filter(fn ($reply) => in_array($reply->user_id, $staffIds, true));
        if ($staffReplies->isNotEmpty()) {
            // A primeira resposta da equipe vem em até ~2 dias úteis e em horário comercial.
            expect($staffReplies->first()->created_at->diffInHours($ticket->created_at, true))->toBeLessThan(60)
                ->and($staffReplies->first()->created_at->hour)->toBeGreaterThanOrEqual(8);
        }

        if (in_array($ticket->status, ['resolved', 'closed'], true)) {
            // Resolvido/fechado sempre tem conversa, e a equipe participou dela.
            expect($replies)->not->toBeEmpty()->and($staffReplies)->not->toBeEmpty();
        }
        if ($ticket->status === 'open') {
            // Aberto = a equipe ainda não respondeu à última mensagem; e é recente (SLA).
            expect($ticket->created_at->greaterThan($now->subDays(3)))->toBeTrue();
            if ($last) {
                expect(in_array($last->user_id, $staffIds, true))->toBeFalse();
            }
        }
    }

    // A conversa tem respostas da equipe e do usuário.
    expect(DB::table('support_replies')->whereIn('user_id', $staffIds)->count())->toBeGreaterThan(20)
        ->and(DB::table('support_replies')->whereNotIn('user_id', $staffIds)->count())->toBeGreaterThan(5);
});

test('reports target existing demo content, with varied reasons and coherent moderation', function () {
    $ctx = opsPrepare();
    opsRun($ctx);

    $reports = Report::with(['reporter', 'reportedUser.profile'])->get();
    expect($reports)->toHaveCount(14)
        ->and($reports->where('status', 'pending'))->toHaveCount(7)
        ->and($reports->where('status', 'reviewed'))->toHaveCount(2)
        ->and($reports->where('status', 'resolved'))->toHaveCount(5)
        ->and($reports->pluck('reason')->unique()->count())->toBeGreaterThanOrEqual(4);

    $blocked = DB::table('blocked_users')->get()->map(fn ($b) => $b->user_id.':'.$b->blocked_user_id)->all();
    foreach ($reports as $report) {
        expect($report->reporter->email)->toEndWith('@demo.example.com')
            ->and($report->reporter->isSuspended())->toBeFalse()
            ->and($report->reporter_id)->not->toBe($report->reported_user_id)
            ->and($report->reportedUser->email)->toEndWith('@demo.example.com')
            ->and($report->updated_at->greaterThanOrEqualTo($report->created_at))->toBeTrue()
            ->and($report->created_at->lessThanOrEqualTo($ctx->now()))->toBeTrue()
            ->and($report->created_at->greaterThan($report->reporter->created_at))->toBeTrue();

        if ($report->status === 'pending') {
            expect($report->updated_at->equalTo($report->created_at))->toBeTrue();
        }
        if ($report->reportable_type) {
            expect($report->reportable)->not->toBeNull()
                ->and($report->reportable->user_id)->toBe($report->reported_user_id)
                ->and(in_array($report->reporter_id.':'.$report->reported_user_id, $blocked, true))->toBeFalse();
        }
    }

    // Cada tipo de alvo aparece; posts/comentários marcados como reportable foram preferidos.
    expect($reports->whereNull('reportable_type'))->toHaveCount(4)
        ->and($reports->where('reportable_type', (new Post)->getMorphClass()))->toHaveCount(6)
        ->and($reports->where('reportable_type', (new Comment)->getMorphClass()))->toHaveCount(3)
        ->and($reports->where('reportable_type', (new Activity)->getMorphClass()))->toHaveCount(1);
    $flaggedPosts = DB::table('showcase_records')->where('table_name', 'posts')->where('extra', 'like', '%reportable%')->pluck('record_id')->map(fn ($id) => (int) $id)->all();
    foreach ($reports->where('reportable_type', (new Post)->getMorphClass()) as $report) {
        expect($flaggedPosts)->toContain($report->reportable_id);
    }

    // Moderação: as contas banida e suspensa têm denúncia resolvida contra elas.
    foreach (['diego.machado', 'simone.pacheco'] as $slug) {
        $user = $ctx->user($slug);
        expect($user->isSuspended())->toBeTrue()
            ->and($reports->where('reported_user_id', $user->id)->where('status', 'resolved')->count())->toBeGreaterThanOrEqual(1);
    }
});

test('payments match the plan prices and tell a coherent billing story', function () {
    $ctx = opsPrepare();
    opsRun($ctx);

    $monthly = SubscriptionPlan::where('billing_period', 'monthly')->value('price');
    $yearly = SubscriptionPlan::where('billing_period', 'yearly')->value('price');
    $payments = DB::table('payment_histories')->orderBy('created_at')->get();
    expect($payments)->not->toBeEmpty();

    foreach ($payments as $payment) {
        $user = User::with('profile')->find($payment->user_id);
        $subscription = DB::table('subscriptions')->where('stripe_id', $payment->subscription_id)->first();
        expect($payment->stripe_payment_id)->toStartWith('pi_showcase_')
            ->and($subscription->user_id)->toBe($user->id)
            ->and($payment->amount)->toBe($user->profile->plan === 'annual' ? $yearly : $monthly)
            ->and($payment->currency)->toBe('BRL')
            ->and(CarbonImmutable::parse($payment->created_at)->greaterThanOrEqualTo(CarbonImmutable::parse($subscription->created_at)))->toBeTrue()
            ->and(CarbonImmutable::parse($payment->created_at)->lessThanOrEqualTo($ctx->now()))->toBeTrue()
            ->and($payment->invoice_url)->toBeNull();
    }

    // Todo pagante tem ao menos uma cobrança aprovada; monthly: uma por mês; annual: uma.
    foreach (User::with('profile')->whereHas('profile', fn ($q) => $q->whereIn('plan', ['monthly', 'annual']))->where('email', 'like', '%@demo.example.com')->get() as $user) {
        $ok = $payments->where('user_id', $user->id)->where('status', 'succeeded');
        expect($ok->count())->toBeGreaterThanOrEqual(1);
        if ($user->profile->plan === 'annual') {
            expect($payments->where('user_id', $user->id))->toHaveCount(1);
        }
    }

    // Um reembolso (cobrança duplicada) e uma falha seguida de nova tentativa aprovada.
    expect($payments->where('status', 'refunded'))->toHaveCount(1)
        ->and($payments->where('status', 'failed'))->toHaveCount(1);
    $refunded = $payments->firstWhere('status', 'refunded');
    $original = $payments->where('user_id', $refunded->user_id)->where('status', 'succeeded')
        ->first(fn ($p) => CarbonImmutable::parse($p->created_at)->diffInMinutes(CarbonImmutable::parse($refunded->created_at), true) <= 5);
    expect($original)->not->toBeNull();

    $failed = $payments->firstWhere('status', 'failed');
    $retry = $payments->where('user_id', $failed->user_id)->where('status', 'succeeded')
        ->first(fn ($p) => CarbonImmutable::parse($p->created_at)->greaterThan(CarbonImmutable::parse($failed->created_at)) && CarbonImmutable::parse($p->created_at)->diffInDays(CarbonImmutable::parse($failed->created_at), true) <= 4);
    expect($retry)->not->toBeNull();

    // Os chamados correspondentes existem e vêm depois da cobrança.
    $refundTicket = Support::where('user_id', $refunded->user_id)->where('subject', 'like', 'Cobrança em duplicidade%')->first();
    $failedTicket = Support::where('user_id', $failed->user_id)->where('subject', 'like', 'Cobrança recusada%')->first();
    expect($refundTicket->created_at->greaterThan(CarbonImmutable::parse($refunded->created_at)))->toBeTrue()
        ->and($failedTicket->created_at->greaterThan(CarbonImmutable::parse($failed->created_at)))->toBeTrue()
        ->and($failedTicket->status)->toBe('resolved')
        ->and($failedTicket->updated_at->greaterThanOrEqualTo(CarbonImmutable::parse($retry->created_at)))->toBeTrue();

    // Nunca cria nem altera planos.
    expect(SubscriptionPlan::count())->toBe(2);
});

test('the owner gets panel notifications in the real notification format', function () {
    $ctx = opsPrepare();
    $before = $ctx->owner()->profile->only(['role', 'plan', 'status']);
    opsRun($ctx);
    $owner = $ctx->owner();

    $notifications = $owner->notifications()->get();
    expect($notifications->count())->toBeGreaterThan(8)
        ->and($notifications->pluck('type')->unique()->sort()->values()->all())->toBe([TicketCreated::class, UserRegistered::class])
        ->and($owner->unreadNotifications()->count())->toBeBetween(1, 12);

    $ticket = $notifications->firstWhere('type', TicketCreated::class);
    expect($ticket->data)->toHaveKeys(['type_key', 'title', 'description', 'icon', 'icon_bg', 'icon_color'])
        ->and($ticket->data['type_key'])->toBe('tickets')
        ->and($ticket->data['title'])->toStartWith('Novo Ticket Aberto: TICKET-')
        ->and($ticket->data['link'])->toStartWith('/support/');
    $register = $notifications->firstWhere('type', UserRegistered::class);
    expect($register->data['type_key'])->toBe('registers')
        ->and($register->data['description'])->toContain('@demo.example.com');

    // Nada no estado do dono além das linhas de notifications (que o purge remove).
    expect($owner->fresh()->profile->only(['role', 'plan', 'status']))->toBe($before);
});

test('runs without an owner, without plans and without feed targets', function () {
    $ctx = opsPrepare(plans: false, targets: false, owner: false);
    opsRun($ctx);

    expect(DB::table('payment_histories')->count())->toBe(0)
        ->and(DB::table('notifications')->count())->toBe(0)
        ->and(Support::count())->toBe(18)
        ->and(Report::count())->toBe(4) // só as denúncias contra usuários
        ->and(Report::whereNotNull('reportable_type')->count())->toBe(0);

    // Sem dono, a equipe é a moderadora demo.
    expect(DB::table('support_replies')->where('user_id', $ctx->user('claudia.ribeiro')->id)->count())->toBeGreaterThan(20);
});

test('running twice is idempotent and deterministic', function () {
    $ctx = opsPrepare();
    opsRun($ctx);
    $counts = opsCounts();
    $tracked = $ctx->trackedCounts('operations');
    $snapshot = [
        Support::orderBy('id')->get(['ticket_id', 'status', 'created_at', 'updated_at'])->toArray(),
        Report::orderBy('id')->get(['reporter_id', 'reportable_id', 'reason', 'details', 'status', 'created_at'])->toArray(),
        DB::table('payment_histories')->orderBy('id')->get(['stripe_payment_id', 'amount', 'status', 'created_at'])->toArray(),
    ];

    opsRun($ctx);

    expect(opsCounts())->toBe($counts)
        ->and($ctx->trackedCounts('operations'))->toBe($tracked)
        ->and($tracked)->toMatchArray(['supports' => 18, 'reports' => 14])
        ->and($tracked)->toHaveKeys(['support_replies', 'payment_histories', 'notifications']);
    expect([
        Support::orderBy('id')->get(['ticket_id', 'status', 'created_at', 'updated_at'])->toArray(),
        Report::orderBy('id')->get(['reporter_id', 'reportable_id', 'reason', 'details', 'status', 'created_at'])->toArray(),
        DB::table('payment_histories')->orderBy('id')->get(['stripe_payment_id', 'amount', 'status', 'created_at'])->toArray(),
    ])->toEqual($snapshot);
});

test('purge returns every table to its state before the module', function () {
    $ctx = opsPrepare();
    $before = opsCounts();
    $beforeTracked = $ctx->trackedCounts();

    opsRun($ctx);
    expect(opsCounts())->not->toBe($before);
    (new OperationsModule)->purge($ctx);

    expect(opsCounts())->toBe($before)
        ->and($ctx->trackedCounts())->toBe($beforeTracked)
        ->and($ctx->trackedModules())->not->toContain('operations');

    // O purge geral (dependentes antes de users) deixa o banco só com o dono.
    opsRun($ctx);
    foreach (array_reverse(['users', 'feed', 'activities', 'operations']) as $module) {
        $ctx->purgeTracked($module);
    }
    expect(User::count())->toBe(1)
        ->and(DB::table('showcase_records')->count())->toBe(0)
        ->and(DB::table('supports')->count())->toBe(0)
        ->and(DB::table('reports')->count())->toBe(0)
        ->and(DB::table('payment_histories')->count())->toBe(0)
        ->and(DB::table('notifications')->count())->toBe(0);
});

test('nothing is sent: no mail, notification, broadcast event, and no Stripe call', function () {
    Mail::fake();
    Notification::fake();
    Event::fake([ReportCreated::class]);
    Http::fake();

    opsRun(opsPrepare());

    Mail::assertNothingSent();
    Mail::assertNothingQueued();
    Notification::assertNothingSent();
    Event::assertNotDispatched(ReportCreated::class);
    Http::assertNothingSent();
});

test('the panel screens list the demo operations data', function () {
    $ctx = opsPrepare();
    opsRun($ctx);

    $owner = $ctx->owner();
    $this->actingAs($owner);

    expect(Support::whereIn('status', ['pending', 'open'])->count())->toBe(8)
        ->and(Report::where('status', 'pending')->count())->toBe(7);

    Livewire\Livewire::test(Stats::class)
        ->assertSet('pendingReports', 7)
        ->assertSet('openTickets', 8);
    Livewire\Livewire::test(ReportIndex::class)->assertStatus(200);
    Livewire\Livewire::test(SupportList::class)->assertStatus(200);
});
