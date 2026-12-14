<?php

use App\Events\MessageSent;
use App\Models\Message;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\Showcase\Modules\ChatModule;
use Database\Seeders\Showcase\Modules\UsersModule;
use Database\Seeders\Showcase\ShowcaseContext;
use Database\Seeders\Showcase\ShowcaseModules;
use Database\Seeders\Showcase\Support\ChatPdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    // Disco `public` só deste teste (pasta própria), para execuções paralelas de outros testes não apagarem os arquivos.
    $this->root = storage_path('framework/testing/disks/chat-showcase-'.uniqid());
    Storage::set('public', Storage::createLocalDriver(['driver' => 'local', 'root' => $this->root]));
    Http::fake(['*' => Http::response('', 404)]); // sem rede: imagens de reserva (GD)
    $this->now = CarbonImmutable::parse('2026-12-15 12:00:00');
});

afterEach(fn () => File::deleteDirectory($this->root));

/** O dono (super-admin) fictício do teste: conta antiga, para as conversas dele terem histórico. */
function chatShowcaseOwner(CarbonImmutable $now): User
{
    $owner = User::factory()->create(['email' => config('app.super_admin_email'), 'name' => 'Dono Original']);
    $owner->forceFill(['created_at' => $now->subDays(200)])->save();

    return $owner;
}

/** Roda só `users` + `chat` (sem depender dos demais módulos), como `showcase:seed --only=users,chat`. */
function runChatShowcase(CarbonImmutable $now): ShowcaseContext
{
    $ctx = new ShowcaseContext($now);
    foreach (ShowcaseModules::order(['users' => new UsersModule, 'chat' => new ChatModule]) as $name => $module) {
        $ctx->beginModule($name);
        $module->run($ctx);
    }

    return $ctx;
}

function purgeChatShowcase(ShowcaseContext $ctx): void
{
    foreach (['chat', 'users'] as $name) {
        $ctx->beginModule($name);
        (['users' => new UsersModule, 'chat' => new ChatModule][$name])->purge($ctx);
    }
}

/** Contagem de linhas de todas as tabelas, para comparar o banco antes e depois. */
function chatShowcaseTableCounts(): array
{
    $counts = [];
    foreach (DB::select("select name from sqlite_master where type = 'table' and name not like 'sqlite_%' order by name") as $table) {
        $counts[$table->name] = DB::table($table->name)->count();
    }

    return $counts;
}

/** @return array<string, list<Message>> mensagens por conversa ("menor id-maior id"), em ordem cronológica */
function chatShowcaseConversations(): array
{
    $conversations = [];
    foreach (Message::orderBy('created_at')->orderBy('id')->get() as $message) {
        $conversations[min($message->sender_id, $message->receiver_id).'-'.max($message->sender_id, $message->receiver_id)][] = $message;
    }

    return $conversations;
}

test('the chat module creates rich, coherent direct conversations', function () {
    $owner = chatShowcaseOwner($this->now);
    $ctx = runChatShowcase($this->now);

    $conversations = chatShowcaseConversations();
    $messages = Message::all();

    expect(count($conversations))->toBeBetween(40, 65)
        ->and(DB::table('chat_groups')->count())->toBe(0)
        ->and(DB::table('group_messages')->count())->toBe(0)
        ->and($ctx->tracked('messages'))->toHaveCount($messages->count());

    $hidden = User::whereHas('profile', fn ($q) => $q->whereIn('status', User::BLOCKED_STATUSES))->pluck('id')->all();
    foreach ($conversations as $thread) {
        expect(count($thread))->toBeBetween(6, 60);
        $last = null;
        foreach ($thread as $message) {
            expect($message->sender_id)->not->toBe($message->receiver_id)
                ->and(in_array($message->sender_id, $hidden, true) || in_array($message->receiver_id, $hidden, true))->toBeFalse()
                ->and($message->created_at->lessThanOrEqualTo($this->now))->toBeTrue()
                ->and($message->created_at->hour)->toBeGreaterThanOrEqual(6)
                ->and(trim($message->content))->not->toBeEmpty()
                ->and($message->content)->not->toContain('Teste')->not->toContain('Lorem');
            if ($last) {
                expect($message->created_at->greaterThan($last))->toBeTrue(); // sem horários repetidos, em ordem
            }
            $last = $message->created_at;

            if ($message->read_at) {
                expect($message->read_at->greaterThanOrEqualTo($message->created_at))->toBeTrue()
                    ->and($message->read_at->lessThanOrEqualTo($this->now))->toBeTrue();
            }
        }
        // Dentro de uma conversa, as duas pessoas falam.
        expect(collect($thread)->pluck('sender_id')->unique())->toHaveCount(2);
    }

    // Não lidas: só mensagens recentes.
    $unread = Message::whereNull('read_at')->get();
    expect($unread)->not->toBeEmpty();
    foreach ($unread as $message) {
        expect($message->created_at->greaterThan($this->now->subDays(3)))->toBeTrue();
    }

    // Anexos no formato do controller; arquivos existem e foram registrados.
    $images = Message::where('type', 'image')->get();
    $withImages = collect($conversations)->filter(fn (array $thread) => collect($thread)->contains('type', 'image'))->count();
    expect($images)->not->toBeEmpty()
        ->and($withImages / count($conversations))->toBeBetween(0.04, 0.3);
    foreach ($images as $message) {
        expect($message->file_path)->toStartWith('storage/messages/images/');
        Storage::disk('public')->assertExists(substr($message->file_path, strlen('storage/')));
        expect($ctx->isTracked(ShowcaseContext::FILES, substr($message->file_path, strlen('storage/'))))->toBeTrue();
    }
    foreach (Message::where('type', 'document')->get() as $message) {
        expect($message->file_path)->toStartWith('storage/messages/documents/')->toEndWith('.pdf')
            ->and($message->content)->toEndWith('.pdf')
            ->and(Storage::disk('public')->get(substr($message->file_path, strlen('storage/'))))->toStartWith('%PDF-1.4');
    }
    expect(Message::whereNotNull('file_path')->whereNotIn('type', ['image', 'document'])->count())->toBe(0);

    // Arquivadas e silenciadas: preferências por usuário e a marca nas mensagens (que é o que a API lê).
    $archived = DB::table('chat_preferences')->where('is_archived', true)->get();
    expect(DB::table('chat_preferences')->where('is_muted', true)->count())->toBeGreaterThan(0)
        ->and($archived)->not->toBeEmpty();
    foreach ($archived as $preference) {
        expect(Message::where(fn ($q) => $q->where('sender_id', $preference->user_id)->where('receiver_id', $preference->peer_id)->where('archived_by_sender', true))
            ->orWhere(fn ($q) => $q->where('sender_id', $preference->peer_id)->where('receiver_id', $preference->user_id)->where('archived_by_receiver', true))
            ->exists())->toBeTrue();
    }

    expect($owner->fresh()->name)->toBe('Dono Original');
});

test('blocked pairs do not talk after the block, and a conversation before it is plausible', function () {
    chatShowcaseOwner($this->now);
    runChatShowcase($this->now);

    $blocks = DB::table('blocked_users')->get();
    expect($blocks)->not->toBeEmpty();

    $before = 0;
    foreach ($blocks as $block) {
        $between = Message::where(fn ($q) => $q->where('sender_id', $block->user_id)->where('receiver_id', $block->blocked_user_id))
            ->orWhere(fn ($q) => $q->where('sender_id', $block->blocked_user_id)->where('receiver_id', $block->user_id))
            ->get();
        foreach ($between as $message) {
            expect($message->created_at->lessThan(CarbonImmutable::parse($block->created_at)))->toBeTrue();
        }
        $before += $between->count() > 0 ? 1 : 0;
    }

    // O bloqueio entre duas contas ativas foi precedido de uma conversa; as de contas banidas/suspensas não têm chat.
    expect($before)->toBeGreaterThanOrEqual(1);
});

test('the owner gets 8 conversations, some with unread messages the app shows as a badge', function () {
    $owner = chatShowcaseOwner($this->now);
    runChatShowcase($this->now);

    $mine = Message::where('sender_id', $owner->id)->orWhere('receiver_id', $owner->id)->get();
    $peers = $mine->map(fn (Message $m) => $m->sender_id === $owner->id ? $m->receiver_id : $m->sender_id)->unique();
    expect($peers)->toHaveCount(8)
        ->and($mine->where('sender_id', $owner->id))->not->toBeEmpty()
        ->and($mine->where('receiver_id', $owner->id))->not->toBeEmpty();

    $unreadByPeer = $mine->where('receiver_id', $owner->id)->whereNull('read_at')->groupBy('sender_id');
    expect($unreadByPeer->count())->toBeBetween(2, 3)
        ->and($mine->where('sender_id', $owner->id)->whereNull('read_at'))->toBeEmpty(); // o que o dono enviou foi lido

    $moderator = User::where('email', 'claudia.ribeiro@demo.example.com')->first();
    $influencers = User::whereIn('email', ['fernanda.bastos@demo.example.com', 'priscila.andrade@demo.example.com'])->pluck('id');
    expect($peers->contains($moderator->id))->toBeTrue()
        ->and($peers->intersect($influencers))->toHaveCount(2);

    // O que o app vê: lista de conversas (a arquivada só em ?archived=1) e o total de não lidas.
    $this->actingAs($owner->fresh(), 'sanctum');
    $list = $this->getJson('/api/conversations')->assertOk()->json('data');
    $archived = $this->getJson('/api/conversations?archived=1')->assertOk()->json('data');
    expect(count($list))->toBe(7)->and(count($archived))->toBe(1)
        ->and(array_sum(array_column($list, 'unread_count')))->toBe($mine->where('receiver_id', $owner->id)->whereNull('read_at')->count());

    $first = $list[0];
    $this->getJson('/api/messages/'.$first['user']['id'])->assertOk()->assertJsonPath('success', true);
});

test('running the chat twice duplicates nothing and recreating gives the same conversations', function () {
    chatShowcaseOwner($this->now);
    $ctx = runChatShowcase($this->now);

    $first = chatShowcaseTableCounts();
    $digest = fn () => Message::orderBy('sender_id')->orderBy('receiver_id')->orderBy('created_at')->get()
        ->map(fn (Message $m) => [$m->sender_id, $m->receiver_id, $m->created_at->toDateTimeString(), $m->content, $m->type, $m->read_at?->toDateTimeString()])->all();
    $messages = $digest();

    runChatShowcase($this->now);
    expect(chatShowcaseTableCounts())->toBe($first);

    // Em outro dia (as datas mudam com "agora"): continua sem duplicar, porque a conversa já existe.
    runChatShowcase($this->now->addDay()->addMinutes(37));
    expect(chatShowcaseTableCounts())->toBe($first);

    // Do zero, com a mesma semente e o mesmo "agora": as mesmas mensagens (os ids dos usuários mudam, o texto e a hora não).
    purgeChatShowcase($ctx);
    runChatShowcase($this->now);
    $again = $digest();

    expect(count($again))->toBe(count($messages))
        ->and(array_column($again, 3))->toBe(array_column($messages, 3))
        ->and(array_column($again, 2))->toBe(array_column($messages, 2));
});

test('purge leaves the database and the disk as they were', function () {
    $owner = chatShowcaseOwner($this->now);
    $other = User::factory()->create();
    $before = chatShowcaseTableCounts();
    unset($before['showcase_records']);

    $ctx = runChatShowcase($this->now);
    expect(Message::count())->toBeGreaterThan(300)
        ->and(Storage::disk('public')->allFiles())->not->toBeEmpty();

    purgeChatShowcase($ctx);

    $after = chatShowcaseTableCounts();
    expect($after['showcase_records'])->toBe(0);
    unset($after['showcase_records']);

    expect($after)->toBe($before)
        ->and(Message::count())->toBe(0)
        ->and(User::find($owner->id))->not->toBeNull()
        ->and(User::find($other->id))->not->toBeNull()
        ->and(Storage::disk('public')->allFiles())->toBe([]);
});

test('seeding emits no broadcast and works without an owner', function () {
    Event::fake([MessageSent::class]);

    runChatShowcase($this->now);

    Event::assertNotDispatched(MessageSent::class);
    $owners = User::where('email', config('app.super_admin_email'))->count();
    expect($owners)->toBe(0)
        ->and(Message::count())->toBeGreaterThan(300)
        ->and(count(chatShowcaseConversations()))->toBeBetween(40, 57);
});

test('the demo pdf is a valid, tiny document', function () {
    $pdf = ChatPdf::make('Plano 5K - 8 semanas', ['Semana 1 - longão de 3 km', 'Ter: rodagem de 3 km (leve) | Qui: tiros']);

    expect($pdf)->toStartWith('%PDF-1.4')->toEndWith("%%EOF\n")
        ->and(strlen($pdf))->toBeLessThan(2000)
        ->and($pdf)->toContain('/Type /Catalog')->toContain('startxref');
});
