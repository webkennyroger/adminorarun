<?php

namespace Database\Seeders\Showcase\Modules;

use App\Models\Profile;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\Showcase\Personas;
use Database\Seeders\Showcase\ShowcaseContext;
use Database\Seeders\Showcase\ShowcaseModule;
use Illuminate\Support\Facades\DB;

/**
 * Usuários e perfis demo (avatar, capa, bio, plano e assinatura fictícia), o grafo de seguidores/seguindo e
 * alguns bloqueios; além de o dono (super-admin) seguir ~14 contas demo e ser seguido por ~8.
 * Nunca altera perfil, senha nem papel do dono: só adiciona linhas em `followers`, registradas para o purge.
 */
class UsersModule extends ShowcaseModule
{
    private const OWNER_FOLLOWS = 14;

    private const OWNER_FOLLOWERS = 8;

    /** Horários em que as pessoas costumam criar a conta (peso por hora). */
    private const SIGNUP_HOURS = [9 => 2, 10 => 3, 11 => 3, 12 => 3, 14 => 2, 16 => 2, 19 => 4, 20 => 4, 21 => 4, 22 => 2];

    public function name(): string
    {
        return 'users';
    }

    public function run(ShowcaseContext $ctx): void
    {
        $createdAt = $this->createUsers($ctx);

        [$edges, $blocks] = $this->planGraph($ctx);
        $this->insertBlocks($ctx, $blocks);
        $this->insertFollows($ctx, $edges, $createdAt);
        $this->connectOwner($ctx);
    }

    /**
     * @return array<string, CarbonImmutable> momento de criação da conta por slug
     */
    private function createUsers(ShowcaseContext $ctx): array
    {
        $rng = $ctx->rng();
        $createdAt = [];
        $images = $ctx->images();

        foreach ($ctx->personas() as $slug => $persona) {
            // Todos os sorteios acontecem sempre, na mesma ordem, existam ou não os registros (determinismo).
            $joined = $persona['joined_days_ago'];
            $createdAt[$slug] = $ctx->moment($joined + 1, max(1, $joined - 1), self::SIGNUP_HOURS);
            $verifiedAt = $createdAt[$slug]->addMinutes($rng->int(2, 40));
            $phone = '('.$persona['ddd'].') 9'.$rng->int(1000, 9999).'-'.$rng->int(1000, 9999);
            $hasAvatar = ! in_array('new_account', $persona['traits'], true) && ! $rng->chance(0.06);
            $hasCover = $hasAvatar && $rng->chance(0.65);
            $subscribedAt = $createdAt[$slug]->addDays($rng->int(0, 3))->addMinutes($rng->int(10, 600));

            $user = User::where('email', $ctx->email($slug))->first();
            if (! $user) {
                $user = new User([
                    'name' => $persona['name'],
                    'email' => $ctx->email($slug),
                    'password' => $ctx->password(),
                ]);
                $user->forceFill([
                    'email_verified_at' => $verifiedAt,
                    'created_at' => $createdAt[$slug],
                    'updated_at' => $createdAt[$slug],
                ])->save();
            }
            $ctx->track($user, extra: ['slug' => $slug]);
            $createdAt[$slug] = CarbonImmutable::instance($user->created_at);

            $profile = Profile::where('user_id', $user->id)->first() ?? new Profile(['user_id' => $user->id]);
            if (! $profile->exists) {
                $profile->fill([
                    'role' => $persona['role'],
                    'plan' => $persona['plan'],
                    'status' => $persona['status'],
                    'phone' => $phone,
                    'nickname' => $this->uniqueNickname($persona['nickname'], $user->id),
                    'city' => $persona['city'],
                    'state' => $persona['state'],
                    'bio' => $persona['bio'],
                    'gender' => $persona['gender'],
                    'birth_date' => $persona['birth_date'],
                    'height' => (string) $persona['height'],
                    'weight' => (string) $persona['weight'],
                ]);
                $profile->forceFill(['created_at' => $createdAt[$slug], 'updated_at' => $createdAt[$slug]]);
            }

            // Fotos só entram se o perfil ainda não tem uma (não sobrescreve nada que alguém tenha trocado).
            if ($hasAvatar && ! $profile->image) {
                $profile->image = $images->pick('avatar_'.$persona['gender'], $slug, 'avatars')['path'];
            }
            if ($hasCover && ! $profile->cover_image) {
                $profile->cover_image = $images->pick('cover_outdoor', $slug, 'covers')['path'];
            }
            $profile->save();

            if (in_array($persona['plan'], ['monthly', 'annual'], true)) {
                $this->createSubscription($ctx, $user, $slug, $persona['plan'], $subscribedAt);
            }
        }

        return $createdAt;
    }

    private function uniqueNickname(string $nickname, int $userId): string
    {
        $candidate = $nickname;
        $suffix = 1;
        while (Profile::where('nickname', $candidate)->where('user_id', '!=', $userId)->exists()) {
            $candidate = $nickname.$suffix++;
        }

        return $candidate;
    }

    /**
     * Assinatura fictícia do Cashier (ids `sub_showcase_*`/`si_showcase_*`): só linhas no banco, nada vai ao Stripe.
     * O purge as apaga antes de excluir a conta, para a Action nunca tentar cancelá-las.
     */
    private function createSubscription(ShowcaseContext $ctx, User $user, string $slug, string $plan, CarbonImmutable $at): void
    {
        $stripeId = 'sub_showcase_'.substr(sha1($slug), 0, 16);
        if (DB::table('subscriptions')->where('stripe_id', $stripeId)->exists()) {
            return;
        }

        $price = SubscriptionPlan::active()
            ->whereIn('billing_period', $plan === 'annual' ? ['yearly', 'annual'] : ['monthly'])
            ->value('stripe_plan_id') ?? 'price_showcase_'.$plan;

        $subscriptionId = $ctx->insertTracked('subscriptions', [
            'user_id' => $user->id,
            'type' => 'default',
            'stripe_id' => $stripeId,
            'stripe_status' => 'active',
            'stripe_price' => $price,
            'quantity' => 1,
            'created_at' => $at,
            'updated_at' => $at,
        ]);

        $ctx->insertTracked('subscription_items', [
            'subscription_id' => $subscriptionId,
            'stripe_id' => 'si_showcase_'.substr(sha1($slug), 0, 16),
            'stripe_product' => 'prod_showcase_'.$plan,
            'stripe_price' => $price,
            'quantity' => 1,
            'created_at' => $at,
            'updated_at' => $at,
        ]);
    }

    // -- Grafo social ----------------------------------------------------------------------------------------------

    /**
     * Planeja (sem tocar no banco) quem segue quem e quem bloqueia quem.
     *
     * @return array{0: array<string, true>, 1: list<array{0: string, 1: string}>} arestas `a>b` e bloqueios [quem, alvo]
     */
    private function planGraph(ShowcaseContext $ctx): array
    {
        $rng = $ctx->rng();
        $personas = array_values($ctx->personas());
        $count = count($personas);

        $isHidden = fn (array $p) => in_array($p['status'], ['banned', 'suspended'], true);
        $has = fn (array $p, string $trait) => in_array($trait, $p['traits'], true);

        $probability = function (array $from, array $to) use ($isHidden, $has): float {
            if ($has($from, 'new_account')) {
                return $has($to, 'influencer') ? 0.95 : ($has($to, 'moderator') ? 0.9 : 0.04);
            }
            if ($has($to, 'new_account')) {
                return $has($from, 'moderator') ? 1.0 : 0.0;
            }

            $p = 0.14;
            $p += $from['city'] === $to['city'] ? 0.2 : 0.0;
            $p += $from['sport'] === $to['sport'] ? 0.08 : 0.0;
            $p += $from['level'] === $to['level'] ? 0.05 : 0.0;

            if ($has($to, 'influencer')) {
                $p = 0.88;
            } elseif ($has($to, 'moderator')) {
                $p = max($p, 0.45);
            }
            if ($has($to, 'private')) {
                $p *= 0.5;
            }
            if ($isHidden($to)) {
                $p *= 0.6;
            }
            if ($isHidden($from)) {
                $p *= 0.5;
            }

            return min($p, 0.97);
        };

        $edges = [];
        for ($i = 0; $i < $count; $i++) {
            for ($j = $i + 1; $j < $count; $j++) {
                [$a, $b] = [$personas[$i], $personas[$j]];

                $forward = $rng->chance($probability($a, $b));
                if ($forward) {
                    $edges[$a['slug'].'>'.$b['slug']] = true;
                }

                $back = $probability($b, $a);
                if ($forward && ! $has($a, 'new_account') && ! $has($b, 'new_account')) {
                    $back = max($back, 0.55);
                }
                if ($rng->chance($back)) {
                    $edges[$b['slug'].'>'.$a['slug']] = true;
                }
            }
        }

        // Bloqueios: o banido bloqueado por duas pessoas, o suspenso por uma, e um desentendimento entre ativos.
        $blocks = [];
        $active = array_values(array_filter($personas, fn ($p) => ! $isHidden($p) && ! $has($p, 'new_account') && ! $has($p, 'influencer') && ! $has($p, 'moderator')));
        $banned = Personas::find(Personas::withTrait('banned')[0]);
        $suspended = Personas::find(Personas::withTrait('suspended')[0]);

        foreach ($rng->pickMany($active, 2) as $blocker) {
            $blocks[] = [$blocker['slug'], $banned['slug']];
        }
        foreach ($rng->pickMany(array_filter($active, fn ($p) => $p['slug'] !== $blocks[0][0] && $p['slug'] !== $blocks[1][0]), 1) as $blocker) {
            $blocks[] = [$blocker['slug'], $suspended['slug']];
        }
        [$one, $other] = $rng->pickMany($active, 2);
        $blocks[] = [$one['slug'], $other['slug']];

        // Quem bloqueou (ou foi bloqueado) deixa de se seguir.
        foreach ($blocks as [$blocker, $blocked]) {
            unset($edges[$blocker.'>'.$blocked], $edges[$blocked.'>'.$blocker]);
        }

        return [$edges, $blocks];
    }

    /** @param  list<array{0: string, 1: string}>  $blocks */
    private function insertBlocks(ShowcaseContext $ctx, array $blocks): void
    {
        foreach ($blocks as [$blocker, $blocked]) {
            $at = $ctx->moment(40, 3);
            $blockerId = $ctx->user($blocker)->id;
            $blockedId = $ctx->user($blocked)->id;

            if (DB::table('blocked_users')->where('user_id', $blockerId)->where('blocked_user_id', $blockedId)->exists()) {
                continue;
            }

            $ctx->insertTracked('blocked_users', [
                'user_id' => $blockerId,
                'blocked_user_id' => $blockedId,
                'created_at' => $at,
                'updated_at' => $at,
            ]);
        }
    }

    /**
     * @param  array<string, true>  $edges
     * @param  array<string, CarbonImmutable>  $createdAt
     */
    private function insertFollows(ShowcaseContext $ctx, array $edges, array $createdAt): void
    {
        $users = $ctx->users();

        foreach (array_keys($edges) as $edge) {
            [$from, $to] = explode('>', $edge);
            $since = max($createdAt[$from], $createdAt[$to])->addHours(2);
            $daysSince = (int) ceil($since->diffInDays($ctx->now(), true));
            $at = $ctx->moment(max($daysSince, 1), 0);
            if ($at->lessThan($since)) {
                $at = $since->lessThan($ctx->now()) ? $since : $ctx->now();
            }

            $this->follow($ctx, $users[$from]->id, $users[$to]->id, $at);
        }
    }

    private function follow(ShowcaseContext $ctx, int $followerId, int $followingId, CarbonImmutable $at): void
    {
        if (DB::table('followers')->where('follower_id', $followerId)->where('following_id', $followingId)->exists()) {
            return;
        }

        $ctx->insertTracked('followers', [
            'follower_id' => $followerId,
            'following_id' => $followingId,
            'created_at' => $at,
            'updated_at' => $at,
        ]);
    }

    /** O dono segue ~14 contas demo e é seguido por ~8 (só linhas em `followers`; o perfil dele não é tocado). */
    private function connectOwner(ShowcaseContext $ctx): void
    {
        $rng = $ctx->rng();
        $personas = array_values($ctx->personas());
        $eligible = array_values(array_filter($personas, fn ($p) => $p['status'] === 'active' && ! in_array('new_account', $p['traits'], true)));

        // Sorteios feitos antes de saber se o dono existe, para o resultado não depender disso.
        $always = array_values(array_filter($eligible, fn ($p) => array_intersect(['influencer', 'moderator'], $p['traits']) !== []));
        $others = array_values(array_filter($eligible, fn ($p) => $always === [] || ! in_array($p, $always, true)));
        $followed = [...$always, ...$rng->pickMany($others, self::OWNER_FOLLOWS - count($always))];
        $followers = $rng->pickMany($eligible, self::OWNER_FOLLOWERS);
        $followedAt = [];
        foreach ($followed as $persona) {
            $followedAt[$persona['slug']] = $ctx->moment(min($persona['joined_days_ago'], 120), 1);
        }
        $followerAt = [];
        foreach ($followers as $persona) {
            $followerAt[$persona['slug']] = $ctx->moment(min($persona['joined_days_ago'], 100), 1);
        }

        $owner = $ctx->owner();
        if (! $owner) {
            return;
        }

        foreach ($followed as $persona) {
            $this->follow($ctx, $owner->id, $ctx->user($persona['slug'])->id, $followedAt[$persona['slug']]);
        }
        foreach ($followers as $persona) {
            $this->follow($ctx, $ctx->user($persona['slug'])->id, $owner->id, $followerAt[$persona['slug']]);
        }
    }
}
