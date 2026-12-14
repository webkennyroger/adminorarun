<?php

namespace Database\Seeders\Showcase\Modules;

use App\Models\Comment;
use App\Models\PollOption;
use App\Models\Post;
use App\Models\Story;
use Carbon\CarbonImmutable;
use Database\Seeders\Showcase\ShowcaseContext;
use Database\Seeders\Showcase\ShowcaseModule;
use Database\Seeders\Showcase\Support\FeedCorpus;
use Database\Seeders\Showcase\Support\FeedTalk;
use Illuminate\Support\Facades\DB;

/**
 * Conteúdo social que não são atividades: posts (texto, foto, dicas, pedidos de ajuda, relatos de prova), enquetes
 * com votos, comentários com respostas e fotos, curtidas, itens salvos e stories. Respeita bloqueios, contas
 * ocultas (banidas/suspensas) e a privacidade de cada persona (`followers` vira `friends` no post, como o app grava).
 *
 * Os posts "ríspidos" (alvo de denúncias do módulo Operations) ficam registrados com `extra.reportable = true`:
 * `select record_id from showcase_records where module = 'feed' and extra like '%reportable%'`.
 */
class FeedModule extends ShowcaseModule
{
    private const LIKE_TYPES = ['post' => Post::class, 'comment' => Comment::class];

    /** Peso por faixa de dias atrás (mais denso nas últimas semanas). */
    private const BANDS = ['recent' => 55, 'middle' => 30, 'old' => 15];

    private const BAND_DAYS = ['recent' => [14, 0], 'middle' => [35, 15], 'old' => [60, 36]];

    /** Quantidade de comentários de primeiro nível por tipo de post (mín, máx). */
    private const COMMENTS = [
        'help' => [2, 6], 'question' => [2, 5], 'tip' => [1, 3], 'pr' => [2, 5], 'achievement' => [2, 5],
        'race_report' => [2, 5], 'gear' => [1, 2], 'food' => [1, 2], 'plain' => [0, 2], 'meetup' => [1, 3],
        'rant' => [3, 5], 'notice' => [3, 5], 'poll' => [2, 5],
    ];

    private const LIKE_KIND_FACTOR = [
        'pr' => 1.4, 'achievement' => 1.3, 'race_report' => 1.3, 'tip' => 1.1, 'meetup' => 1.1, 'food' => 1.05,
        'plain' => 0.95, 'question' => 0.75, 'help' => 0.65, 'gear' => 0.9, 'rant' => 0.3, 'notice' => 0.9, 'poll' => 0.9,
    ];

    private ShowcaseContext $ctx;

    private CarbonImmutable $now;

    /** @var array<string, int> */
    private array $ids = [];

    /** @var array<string, CarbonImmutable> */
    private array $joined = [];

    /** @var array<string, true> */
    private array $hidden = [];

    /** @var array<string, true> "a>b" = a segue b */
    private array $follows = [];

    /** @var array<string, list<string>> */
    private array $followersOf = [];

    /** @var array<string, true> "a|b" nos dois sentidos */
    private array $blocked = [];

    /** @var array<string, true> */
    private array $likeSet = [];

    /** @var array<string, true> */
    private array $saveSet = [];

    public function name(): string
    {
        return 'feed';
    }

    public function dependsOn(): array
    {
        return ['users'];
    }

    public function run(ShowcaseContext $ctx): void
    {
        $this->ctx = $ctx;
        $this->now = $ctx->now();
        $this->loadSocialGraph();

        $plans = $this->planPosts();
        $plans = array_merge($plans, $this->planPolls());
        usort($plans, fn (array $a, array $b) => [$a['when'], $a['key']] <=> [$b['when'], $b['key']]);
        $this->markBullyTarget($plans);

        foreach ($plans as $index => $plan) {
            $plans[$index]['post'] = $this->persistPost($plan);
        }

        foreach ($plans as $plan) {
            $this->engage($plan);
        }

        $this->createStories();
        $this->ownerEngagement($plans);
    }

    // -- Estado compartilhado ---------------------------------------------------------------------------------------

    private function loadSocialGraph(): void
    {
        $users = $this->ctx->users();
        $slugOf = [];
        foreach ($users as $slug => $user) {
            $this->ids[$slug] = $user->id;
            $slugOf[$user->id] = $slug;
            $this->joined[$slug] = CarbonImmutable::instance($user->created_at);
            if ($user->profile && in_array($user->profile->status, ['banned', 'suspended', 'inactive'], true)) {
                $this->hidden[$slug] = true;
            }
        }

        $this->follows = [];
        $this->followersOf = array_fill_keys(array_keys($this->ids), []);
        foreach (DB::table('followers')->whereIn('follower_id', $this->ids)->whereIn('following_id', $this->ids)->orderBy('id')->get(['follower_id', 'following_id']) as $row) {
            $from = $slugOf[$row->follower_id];
            $to = $slugOf[$row->following_id];
            $this->follows[$from.'>'.$to] = true;
            $this->followersOf[$to][] = $from;
        }

        $this->blocked = [];
        foreach (DB::table('blocked_users')->whereIn('user_id', $this->ids)->whereIn('blocked_user_id', $this->ids)->get(['user_id', 'blocked_user_id']) as $row) {
            $this->blocked[$slugOf[$row->user_id].'|'.$slugOf[$row->blocked_user_id]] = true;
            $this->blocked[$slugOf[$row->blocked_user_id].'|'.$slugOf[$row->user_id]] = true;
        }

        $this->likeSet = [];
        foreach (DB::table('likes')->whereIn('user_id', $this->ids)->get(['user_id', 'likeable_id', 'likeable_type']) as $row) {
            $this->likeSet[$row->user_id.':'.$row->likeable_type.':'.$row->likeable_id] = true;
        }

        $this->saveSet = [];
        foreach (DB::table('saved_items')->whereIn('user_id', $this->ids)->get(['user_id', 'saved_item_id', 'saved_item_type']) as $row) {
            $this->saveSet[$row->user_id.':'.$row->saved_item_type.':'.$row->saved_item_id] = true;
        }
    }

    private function isBlocked(string $a, string $b): bool
    {
        return isset($this->blocked[$a.'|'.$b]);
    }

    private function has(string $slug, string $trait): bool
    {
        return in_array($trait, $this->ctx->persona($slug)['traits'], true);
    }

    private function firstName(string $slug): string
    {
        return explode(' ', $this->ctx->persona($slug)['name'])[0];
    }

    // -- Tempo ------------------------------------------------------------------------------------------------------

    /** Minutos de atraso com cauda longa (a maioria reage logo, alguns só dias depois). */
    private function delay(int $maxMinutes): int
    {
        $rng = $this->ctx->rng();
        $unit = $rng->float(0, 1, 4);

        return (int) round(max($maxMinutes, 5) * ($unit ** 2.4)) + $rng->int(3, 25);
    }

    /** Evita madrugada e futuro: antes das 6h vai para a manhã; depois de "agora" volta para a noite anterior. */
    private function humanize(CarbonImmutable $moment, CarbonImmutable $floor): CarbonImmutable
    {
        $rng = $this->ctx->rng();
        [$morningHour, $morningMinute, $eveningHour, $eveningMinute] = [$rng->int(6, 10), $rng->int(0, 59), $rng->int(19, 22), $rng->int(0, 59)];

        if ($moment->hour < 6) {
            $moment = $moment->setTime($morningHour, $morningMinute);
        }
        if ($moment->greaterThan($this->now)) {
            $moment = $moment->subDay()->setTime($eveningHour, $eveningMinute);
        }
        if ($moment->lessThan($floor)) {
            $moment = $floor;
        }

        return $moment->greaterThan($this->now) ? $this->now : $moment;
    }

    /** Instante depois de `$base` (e depois de a pessoa ter criado a conta), até `$maxMinutes` de distância. */
    private function after(CarbonImmutable $base, string $slug, int $maxMinutes): CarbonImmutable
    {
        $floor = $base->greaterThan($this->joined[$slug]->addHour()) ? $base : $this->joined[$slug]->addHour();
        $limit = max(5, (int) min($maxMinutes, $this->now->diffInMinutes($floor, true)));

        return $this->humanize($floor->addMinutes($this->delay($limit)), $floor->greaterThan($this->now) ? $this->now : $floor);
    }

    // -- Planejamento dos posts (só sorteios; nada é gravado) -------------------------------------------------------

    /** @return list<array<string, mixed>> */
    private function planPosts(): array
    {
        $rng = $this->ctx->rng();
        $pools = FeedCorpus::pools();
        $specials = FeedCorpus::specials();
        $plans = [];

        $specialPosts = [
            'claudia.ribeiro' => [['notice_welcome', 34, []], ['notice_photos', 11, []]],
            'felipe.araujo' => [['rant_pace', 7, ['reportable' => true, 'reason' => 'ofensivo', 'note' => 'desmerece quem corre mais devagar']]],
            'matheus.kowalski' => [['rant_bike', 15, ['reportable' => true, 'reason' => 'ofensivo', 'note' => 'generaliza e ofende ciclistas']]],
            'diego.machado' => [['banned_1', 52, ['reportable' => true, 'reason' => 'ofensivo', 'note' => 'conta banida']], ['banned_2', 45, []]],
            'simone.pacheco' => [['suspended_1', 30, []]],
            'isabela.furtado' => [['newbie', 1, []]],
            'marcelo.tavares' => [['private_1', 25, []], ['private_2', 12, []], ['private_3', 4, []]],
        ];

        foreach ($this->ctx->personas() as $slug => $persona) {
            foreach ($specialPosts[$slug] ?? [] as [$key, $daysAgo, $extra]) {
                $when = $this->place($slug, $this->ctx->moment($daysAgo, $daysAgo));
                $plans[] = $this->buildPlan($slug, $specials[$key], $when, 'special:'.$key, $extra);
            }

            $count = match (true) {
                in_array($slug, ['diego.machado', 'simone.pacheco', 'isabela.furtado', 'marcelo.tavares'], true) => 0,
                $this->has($slug, 'influencer') => $rng->int(6, 8),
                $this->has($slug, 'moderator') => $rng->int(1, 2),
                default => $rng->int(3, 5),
            };

            for ($n = 0; $n < $count; $n++) {
                $template = $this->drawTemplate($pools, $persona);
                if ($template === null) {
                    continue;
                }

                $band = (string) $rng->weighted(self::BANDS);
                [$from, $to] = self::BAND_DAYS[$band];
                $when = $this->alignWeekday($this->place($slug, $this->ctx->moment($from, $to)), $template['text'], $this->joined[$slug]->addHours(2));

                $plans[] = $this->buildPlan($slug, $template, $when, 'post:'.$slug.':'.$n);
            }
        }

        return $plans;
    }

    /** Posts que falam de um dia da semana ("Sexta-feira de descanso", "treino de domingo") saem nesse dia (ou na véspera, se convidam). */
    private function alignWeekday(CarbonImmutable $when, string $text, CarbonImmutable $floor): CarbonImmutable
    {
        $weekdays = ['Segunda-feira' => 1, 'Quinta-feira' => 4, 'Sexta-feira' => 5, 'sábado' => 6, 'Sábado' => 6, 'domingo' => 7, 'Domingo' => 7];
        foreach ($weekdays as $word => $isoDay) {
            if (! str_contains($text, $word)) {
                continue;
            }

            $target = preg_match('/^Quem (vem|vai)/u', $text) === 1 ? ($isoDay === 1 ? 7 : $isoDay - 1) : $isoDay;
            $back = $when->subDays(($when->dayOfWeekIso - $target + 7) % 7);
            $forward = $when->addDays(($target - $when->dayOfWeekIso + 7) % 7);
            $candidate = $back->lessThan($this->now->subDays(60)) ? $forward : $back;

            return $candidate->lessThan($floor) || $candidate->greaterThan($this->now) ? $when : $candidate;
        }

        return $when;
    }

    /** Garante que o post não fica antes da criação da conta nem em horário de madrugada. */
    private function place(string $slug, CarbonImmutable $drawn): CarbonImmutable
    {
        $alternative = $this->ctx->rng()->int(30, 900);
        $floor = $this->joined[$slug]->addHours(2);

        return $this->humanize($drawn->lessThan($floor) ? $floor->addMinutes($alternative) : $drawn, $floor);
    }

    /**
     * Sorteia (e consome) um modelo adequado à persona: o esporte e o nível dela definem as piscinas.
     *
     * @param  array<string, list<array<string, mixed>>>  $pools
     * @param  array<string, mixed>  $persona
     * @return array<string, mixed>|null
     */
    private function drawTemplate(array &$pools, array $persona): ?array
    {
        $rng = $this->ctx->rng();
        $level = match ($persona['level']) {
            'iniciante' => 'run_beginner',
            'intermediário' => 'run_mid',
            default => 'run_adv',
        };
        $weights = match ($persona['sport']) {
            'ciclismo' => ['cycling' => 5, 'any' => 2],
            'trail' => ['trail' => 5, 'any' => 2],
            'caminhada' => ['walk' => 5, 'any' => 2],
            default => [$level => 5, 'run' => 3, 'any' => 3],
        };
        if (in_array('influencer', $persona['traits'], true)) {
            $weights['influencer'] = 6;
        }

        $candidates = [];
        foreach ($weights as $group => $weight) {
            $matching = array_keys(array_filter($pools[$group], fn (array $template) => $template['g'] === null || ($template['g'] === 'f') === ($persona['gender'] === 'female')));
            if ($matching !== []) {
                $candidates[$group] = $weight;
            }
        }
        if ($candidates === []) {
            return null;
        }

        $group = (string) $rng->weighted($candidates);
        $matching = array_keys(array_filter($pools[$group], fn (array $template) => $template['g'] === null || ($template['g'] === 'f') === ($persona['gender'] === 'female')));
        $key = $rng->pick($matching);
        $template = $pools[$group][$key];
        unset($pools[$group][$key]);

        return $template;
    }

    /**
     * @param  array<string, mixed>  $template
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function buildPlan(string $slug, array $template, CarbonImmutable $when, string $key, array $extra = []): array
    {
        $rng = $this->ctx->rng();
        $persona = $this->ctx->persona($slug);

        $jitter = $rng->float(0.985, 1.015, 3);
        $extraPhoto = $rng->chance(0.15);
        $inCity = $rng->chance(0.28);
        $community = $rng->chance(match ($template['kind']) {
            'help', 'question', 'meetup', 'rant', 'notice' => 0.7,
            'tip' => 0.55,
            default => $this->has($slug, 'influencer') ? 0.5 : 0.3,
        });
        $tag = $template['tag'] ? $this->drawTag($slug, $when) : null;

        $privacy = match ($persona['privacy']) {
            'followers' => 'friends',
            'private' => 'private',
            default => 'public',
        };
        if (in_array($template['kind'], ['notice'], true)) {
            $privacy = 'public';
        }

        $media = [];
        if ($template['photo'] !== null) {
            $media[] = $this->ctx->images()->pick($template['photo'], $slug.'-'.$key, 'posts')['url'];
            if ($extraPhoto && in_array($template['kind'], ['meetup', 'race_report', 'achievement', 'plain'], true)) {
                $media[] = $this->ctx->images()->pick($template['photo'], $slug.'-'.$key.'-b', 'posts')['url'];
            }
        }

        $meta = $tag ? ['tagged_users' => [['id' => $this->ids[$tag], 'name' => $this->ctx->persona($tag)['name']]]] : null;

        return [
            'type' => 'post',
            'slug' => $slug,
            'kind' => $template['kind'],
            'key' => $key,
            'when' => $when,
            'title' => $template['title'],
            'content' => $this->fill($template['text'], $persona, $jitter, $tag),
            'media' => $media,
            'privacy' => $privacy,
            'feed' => $privacy === 'public' && $community ? 'community' : 'personal',
            'location' => $inCity && $media !== [] ? $persona['city'].', '.$persona['state'] : null,
            'meta' => $meta,
            'mandatory' => $key === 'special:notice_welcome',
            'expires' => null,
            'specific' => $template['c'],
            'tag' => $tag,
            'extra' => $extra,
            'bully' => false,
            'poll' => null,
        ];
    }

    /** Pessoa marcada: alguém da mesma cidade com quem a autora tem vínculo (null se não houver ninguém assim). */
    private function drawTag(string $author, CarbonImmutable $when): ?string
    {
        $rng = $this->ctx->rng();
        $persona = $this->ctx->persona($author);

        $eligible = array_values(array_filter(array_keys($this->ids), fn (string $slug) => $slug !== $author
            && ! isset($this->hidden[$slug])
            && ! $this->has($slug, 'new_account')
            && ! $this->isBlocked($author, $slug)
            && $this->ctx->persona($slug)['city'] === $persona['city']
            && $this->joined[$slug]->lessThan($when->subDay())
            && $this->ctx->persona($slug)['privacy'] !== 'private'));

        $related = array_values(array_filter($eligible, fn (string $slug) => isset($this->follows[$author.'>'.$slug]) || isset($this->follows[$slug.'>'.$author])));
        $pool = $related !== [] ? $related : $eligible;
        $picked = $pool === [] ? null : $rng->pick($pool);

        return $picked;
    }

    /**
     * @param  array<string, mixed>  $persona
     */
    private function fill(string $text, array $persona, float $jitter, ?string $tag): string
    {
        $pace = (float) $persona['pace'];
        $long = (int) max(4, min(32, round($persona['weekly_km'] * 0.34)));

        return strtr($text, [
            '{city}' => $persona['city'],
            '{goal}' => lcfirst($persona['goal']),
            '{pace}' => $this->clock($pace * 60),
            '{t5k}' => $this->clock($pace * 60 * 5 * 0.96 * $jitter),
            '{t10k}' => $this->clock($pace * 60 * 10 * 0.975 * $jitter),
            '{t21k}' => $this->clock($pace * 60 * 21.0975 * 1.02 * $jitter),
            '{i1k}' => $this->clock($pace * 60 * 0.9 * $jitter),
            '{long}' => (string) $long,
            '{km}' => (string) $persona['weekly_km'],
            '{km4}' => number_format($persona['weekly_km'] * 4, 0, ',', '.'),
            '{kmh}' => number_format(60 / $pace, 1, ',', ''),
            '{tag}' => $tag ? $this->firstName($tag) : 'um amigo',
        ]);
    }

    private function clock(float $seconds): string
    {
        $total = (int) round($seconds);
        $hours = intdiv($total, 3600);
        $minutes = intdiv($total % 3600, 60);
        $secs = $total % 60;

        return $hours > 0 ? sprintf('%d:%02d:%02d', $hours, $minutes, $secs) : sprintf('%d:%02d', $minutes, $secs);
    }

    // -- Enquetes ---------------------------------------------------------------------------------------------------

    /** @return list<array<string, mixed>> */
    private function planPolls(): array
    {
        $plans = [];
        foreach (FeedTalk::polls() as $index => $poll) {
            $slug = $poll['author'];
            $when = $this->ctx->moment($poll['days'], $poll['days']);
            $expires = match (true) {
                isset($poll['end']['ago']) => $this->now->subDays($poll['end']['ago'])->setTime(23, 59),
                isset($poll['end']['in']) => $this->now->addDays($poll['end']['in'])->setTime(23, 59),
                default => null,
            };

            $plans[] = [
                'type' => 'poll',
                'slug' => $slug,
                'kind' => 'poll',
                'key' => 'poll:'.$index,
                'when' => $this->place($slug, $when),
                'title' => $poll['title'],
                'content' => $poll['description'],
                'media' => [],
                'privacy' => 'public',
                'feed' => $poll['feed'],
                'location' => null,
                'meta' => ['isMultiple' => $poll['multiple']],
                'mandatory' => $poll['mandatory'],
                'expires' => $expires,
                'specific' => [],
                'tag' => null,
                'extra' => [],
                'bully' => false,
                'poll' => $poll,
            ];
        }

        return $plans;
    }

    // -- Gravação dos posts -----------------------------------------------------------------------------------------

    /** @param  array<string, mixed>  $plan */
    private function persistPost(array $plan): Post
    {
        $userId = $this->ids[$plan['slug']];

        $query = Post::where('user_id', $userId)->where('type', $plan['type'])->where('content', $plan['content']);
        $plan['title'] === null ? $query->whereNull('title') : $query->where('title', $plan['title']);
        $post = $query->first();

        if (! $post) {
            $post = new Post([
                'user_id' => $userId,
                'type' => $plan['type'],
                'title' => $plan['title'],
                'content' => $plan['content'],
                'media' => $plan['media'],
                'feed_type' => $plan['feed'],
                'location' => $plan['location'],
                'privacy' => $plan['privacy'],
                'is_mandatory' => $plan['mandatory'],
                'poll_expires_at' => $plan['expires'],
                'meta' => $plan['meta'],
            ]);
            $post->forceFill(['created_at' => $plan['when'], 'updated_at' => $plan['when']])->save();
        }

        $this->ctx->track($post, extra: $plan['extra']);

        if ($plan['type'] === 'poll') {
            foreach (array_keys($plan['poll']['options']) as $text) {
                $option = PollOption::where('post_id', $post->id)->where('option_text', $text)->first();
                if (! $option) {
                    $option = new PollOption(['post_id' => $post->id, 'option_text' => $text, 'votes_count' => 0]);
                    $option->forceFill(['created_at' => $post->created_at, 'updated_at' => $post->created_at])->save();
                }
                $this->ctx->track($option);
            }
        }

        return $post;
    }

    // -- Interações -------------------------------------------------------------------------------------------------

    /**
     * Quem pode interagir com o post do autor: conta visível, com cadastro anterior ao post, sem bloqueio e dentro
     * da privacidade (post `friends` só para seguidores; `private` para ninguém).
     *
     * @return list<string>
     */
    private function eligible(string $author, string $privacy, CarbonImmutable $postTime): array
    {
        if ($privacy === 'private') {
            return [];
        }

        $eligible = [];
        foreach (array_keys($this->ids) as $slug) {
            if ($slug === $author || isset($this->hidden[$slug]) || $this->isBlocked($author, $slug)
                || $this->joined[$slug]->addHour()->greaterThan($postTime)) {
                continue;
            }
            if ($privacy !== 'public' && ! isset($this->follows[$slug.'>'.$author])) {
                continue;
            }
            $eligible[] = $slug;
        }

        return $eligible;
    }

    /** @param  array<string, mixed>  $plan */
    private function engage(array $plan): void
    {
        /** @var Post $post */
        $post = $plan['post'];
        $author = $plan['slug'];
        $time = CarbonImmutable::instance($post->created_at);
        $eligible = $this->eligible($author, $post->privacy, $time);

        if ($plan['type'] === 'poll') {
            $this->vote($plan, $post, $eligible, $time);
        }

        $comments = $this->comment($plan, $post, $eligible, $time);
        $this->likePost($plan, $post, $eligible, $time);
        $this->likeComments($post, $comments, $eligible);
        $this->savePost($plan, $post, $eligible, $time);
    }

    // -- Votos ------------------------------------------------------------------------------------------------------

    /**
     * @param  array<string, mixed>  $plan
     * @param  list<string>  $eligible
     */
    private function vote(array $plan, Post $post, array $eligible, CarbonImmutable $time): void
    {
        $rng = $this->ctx->rng();
        $poll = $plan['poll'];
        $options = PollOption::where('post_id', $post->id)->get()->keyBy('option_text');
        $existing = DB::table('poll_votes')->where('post_id', $post->id)->get(['user_id', 'poll_option_id'])
            ->map(fn ($row) => $row->user_id.':'.$row->poll_option_id)->flip()->all();

        $end = $post->poll_expires_at ? CarbonImmutable::instance($post->poll_expires_at) : $this->now;
        $end = $end->greaterThan($this->now) ? $this->now : $end;
        $window = max(10, (int) $end->diffInMinutes($time, true));

        foreach ($eligible as $slug) {
            $persona = $this->ctx->persona($slug);
            $turnout = $poll['turnout'];
            if (! ($poll['mandatory'] ?? false)) {
                $turnout *= isset($this->follows[$slug.'>'.$plan['slug']]) ? 1.0 : 0.8;
            }
            if (isset($poll['sport']) && $persona['sport'] !== $poll['sport']) {
                $turnout *= 0.6;
            }

            $votes = $rng->chance(min($turnout, 0.97)) ? 1 : 0;
            $picked = [];
            if ($votes === 1) {
                $remaining = $poll['options'];
                $picked[] = (string) $rng->weighted($remaining);
                if ($poll['multiple']) {
                    foreach ([0.45, 0.15] as $chance) {
                        unset($remaining[end($picked)]);
                        if ($remaining !== [] && $rng->chance($chance)) {
                            $picked[] = (string) $rng->weighted($remaining);
                        } else {
                            break;
                        }
                    }
                }
            }

            $at = $this->humanize($time->addMinutes($this->delay($window)), $time);
            $at = $at->lessThan($this->joined[$slug]->addHour()) ? $this->joined[$slug]->addHour() : $at;
            $at = $at->greaterThan($end) ? $end : $at;

            foreach ($picked as $text) {
                $option = $options[$text];
                if (isset($existing[$this->ids[$slug].':'.$option->id])) {
                    $this->ctx->track('poll_votes', DB::table('poll_votes')->where('user_id', $this->ids[$slug])->where('poll_option_id', $option->id)->value('id'));

                    continue;
                }
                $this->ctx->insertTracked('poll_votes', [
                    'user_id' => $this->ids[$slug],
                    'post_id' => $post->id,
                    'poll_option_id' => $option->id,
                    'created_at' => $at,
                    'updated_at' => $at,
                ]);
            }
        }

        // O contador de cada opção reflete os votos que existem de verdade.
        foreach ($options as $option) {
            $option->update(['votes_count' => DB::table('poll_votes')->where('poll_option_id', $option->id)->count()]);
        }
    }

    // -- Comentários ------------------------------------------------------------------------------------------------

    /**
     * @param  array<string, mixed>  $plan
     * @param  list<string>  $eligible
     * @return list<array{comment: Comment, slug: string}>
     */
    private function comment(array $plan, Post $post, array $eligible, CarbonImmutable $time): array
    {
        $rng = $this->ctx->rng();
        $author = $plan['slug'];
        $kind = $plan['kind'];
        $created = [];

        [$min, $max] = self::COMMENTS[$kind] ?? [0, 3];
        $count = $rng->int($min, $max);
        if ($this->has($author, 'influencer')) {
            $count = (int) ceil($count * 1.5);
        }
        $count = min(max($count, $plan['tag'] ? 1 : 0), count($eligible));

        $weights = [];
        foreach ($eligible as $slug) {
            $weights[$slug] = (isset($this->follows[$slug.'>'.$author]) ? 3 : 1) + ($this->ctx->persona($slug)['city'] === $this->ctx->persona($author)['city'] ? 1 : 0);
            if ($slug === $plan['tag']) {
                $weights[$slug] += 8;
            }
        }

        $commenters = [];
        for ($i = 0; $i < $count; $i++) {
            $slug = (string) $rng->weighted($weights);
            $commenters[] = $slug;
            unset($weights[$slug]);
        }

        $specific = $rng->shuffle($plan['specific']);
        $used = [];
        $authorVisible = ! isset($this->hidden[$author]);

        // A moderadora abre os comentários dos posts ríspidos.
        if ($kind === 'rant' && ! isset($this->hidden[$author]) && in_array('claudia.ribeiro', $eligible, true)) {
            $commenters = array_values(array_unique(['claudia.ribeiro', ...$commenters]));
        }

        foreach ($commenters as $position => $slug) {
            $first = $this->firstName($author);
            $isModerator = $kind === 'rant' && $slug === 'claudia.ribeiro';
            $body = match (true) {
                $isModerator => 'Pessoal, lembrando o combinado da comunidade: respeito acima de tudo. Discordar é ok, desmerecer o treino de quem está começando não é. Vamos manter o clima bom por aqui.',
                $specific !== [] => array_shift($specific),
                default => FeedTalk::genericComment($rng, $kind, $first),
            };
            $photoWanted = $rng->chance(0.12);
            $at = $this->after($time, $slug, 60 * 24 * 6);

            if (isset($used[$body])) {
                continue;
            }
            $used[$body] = true;

            $mediaPath = null;
            if ($photoWanted && ! $isModerator && ($photo = FeedTalk::photoComment($rng, $kind))) {
                $mediaPath = $this->ctx->images()->pick($photo[0], $slug.'-'.$plan['key'].'-comment', 'comments')['path'];
                $body = $photo[1];
            }

            $top = $this->persistComment($post, $slug, $body, null, $at, $mediaPath);
            $created[] = ['comment' => $top, 'slug' => $slug];

            // Resposta de quem escreveu o post.
            $ownerReplies = $authorVisible && ! $isModerator && $slug !== $author && $rng->chance(in_array($kind, ['help', 'question'], true) ? 0.5 : 0.3);
            $replyAt = $this->after($at, $author, 60 * 24 * 3);
            $replyBody = $kind === 'rant' && ! $isModerator
                ? FeedTalk::defensiveReply($rng, $this->firstName($slug))
                : FeedTalk::ownerReply($rng, $this->firstName($slug), $this->ctx->persona($author)['gender'], $kind);
            $followUp = $rng->chance(0.22);
            $followUpAt = $this->after($replyAt, $slug, 60 * 24 * 2);

            $ownerReply = null;
            if ($ownerReplies && ! $this->isBlocked($author, $slug)) {
                $ownerReply = $this->persistComment($post, $author, $replyBody, $top->id, $replyAt);
                $created[] = ['comment' => $ownerReply, 'slug' => $author];

                if ($followUp && $kind !== 'rant') {
                    $followBody = FeedTalk::followUp($rng, $kind);
                    $created[] = ['comment' => $this->persistComment($post, $slug, $followBody, $ownerReply->id, $followUpAt), 'slug' => $slug];
                }
            }

            // Terceiros que concordam.
            $agrees = $rng->chance(0.08) && in_array($kind, ['tip', 'help', 'question', 'gear', 'food', 'plain', 'meetup'], true);
            $thirdPool = array_values(array_filter($eligible, fn (string $other) => $other !== $slug && $other !== $author && ! $this->isBlocked($slug, $other)));
            $third = $thirdPool === [] ? null : $rng->pick($thirdPool);
            $thirdAt = $this->after($at, $third ?? $author, 60 * 24 * 2);
            if ($agrees && $third !== null) {
                $thirdBody = FeedTalk::agreement($rng, $this->firstName($slug));
                $created[] = ['comment' => $this->persistComment($post, $third, $thirdBody, $top->id, $thirdAt), 'slug' => $third];
            }
        }

        if ($plan['bully']) {
            array_push($created, ...$this->bullyThread($post, $author, $time));
        }

        return $created;
    }

    /**
     * Comentário ríspido (leve) de um corredor veloz num PR de iniciante, com resposta da pessoa e da moderadora.
     * É o alvo de denúncia de comentário (`extra.reportable`).
     *
     * @return list<array{comment: Comment, slug: string}>
     */
    private function bullyThread(Post $post, string $author, CarbonImmutable $time): array
    {
        $bully = 'felipe.araujo';
        $moderator = 'claudia.ribeiro';
        $at = $this->after($time, $bully, 60 * 24);
        $replyAt = $this->after($at, $author, 60 * 24);
        $moderationAt = $this->after($at, $moderator, 60 * 24);

        $body = 'Kkkk isso é conquista? Meu avô de 80 anos caminha mais rápido que isso. Pelo menos saiu do sofá, né.';
        $comment = $this->persistComment($post, $bully, $body, null, $at, null, ['reportable' => true, 'reason' => 'ofensivo', 'note' => 'zomba do treino de uma iniciante']);
        $created = [['comment' => $comment, 'slug' => $bully]];

        if (! $this->isBlocked($author, $bully)) {
            $created[] = ['comment' => $this->persistComment($post, $author, 'Cada um no seu tempo, né? Pra mim foi uma vitória enorme.', $comment->id, $replyAt), 'slug' => $author];
        }
        $created[] = ['comment' => $this->persistComment($post, $moderator, 'Felipe, aqui o combinado é respeito, principalmente com quem está começando. Pode apagar esse comentário, por favor?', $comment->id, $moderationAt), 'slug' => $moderator];

        return $created;
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function persistComment(Post $post, string $slug, string $body, ?int $parentId, CarbonImmutable $at, ?string $mediaPath = null, array $extra = []): Comment
    {
        $userId = $this->ids[$slug];
        $query = Comment::where('commentable_type', Post::class)->where('commentable_id', $post->id)->where('user_id', $userId)->where('body', $body);
        $parentId === null ? $query->whereNull('parent_id') : $query->where('parent_id', $parentId);
        $comment = $query->first();

        if (! $comment) {
            $comment = new Comment([
                'user_id' => $userId,
                'body' => $body,
                'media_path' => $mediaPath,
                'commentable_id' => $post->id,
                'commentable_type' => Post::class,
                'parent_id' => $parentId,
            ]);
            $comment->forceFill(['created_at' => $at, 'updated_at' => $at])->save();
        }

        $this->ctx->track($comment, extra: $extra);

        return $comment;
    }

    // -- Curtidas ---------------------------------------------------------------------------------------------------

    /**
     * @param  array<string, mixed>  $plan
     * @param  list<string>  $eligible
     */
    private function likePost(array $plan, Post $post, array $eligible, CarbonImmutable $time): void
    {
        $rng = $this->ctx->rng();
        $author = $plan['slug'];
        $authorPersona = $this->ctx->persona($author);
        $factor = self::LIKE_KIND_FACTOR[$plan['kind']] ?? 1.0;

        foreach ($eligible as $slug) {
            $persona = $this->ctx->persona($slug);
            $follows = isset($this->follows[$slug.'>'.$author]);

            $chance = $follows ? 0.42 : 0.07;
            $chance += $persona['city'] === $authorPersona['city'] ? 0.06 : 0.0;
            $chance += $persona['sport'] === $authorPersona['sport'] ? 0.04 : 0.0;
            if ($this->has($author, 'influencer')) {
                $chance *= 1.7;
            } elseif ($this->has($author, 'moderator')) {
                $chance *= 1.2;
            }
            if ($follows && $authorPersona['level'] === 'iniciante' && in_array($plan['kind'], ['achievement', 'pr', 'help', 'question'], true)) {
                $chance += 0.2;
            }
            $chance *= $factor * ($plan['media'] !== [] ? 1.25 : 1.0);
            if ($slug === $plan['tag']) {
                $chance = 0.95;
            }

            $liked = $rng->chance(min($chance, 0.92));
            $at = $this->after($time, $slug, 60 * 24 * 7);
            if ($liked) {
                $this->like($slug, 'post', $post->id, $at);
            }
        }
    }

    /**
     * @param  list<array{comment: Comment, slug: string}>  $comments
     * @param  list<string>  $eligible
     */
    private function likeComments(Post $post, array $comments, array $eligible): void
    {
        $rng = $this->ctx->rng();
        $author = $this->slugOf($post->user_id);

        foreach ($comments as ['comment' => $comment, 'slug' => $writer]) {
            $commentTime = CarbonImmutable::instance($comment->created_at);
            $candidates = $eligible;
            if (! in_array($author, $candidates, true) && ! isset($this->hidden[$author])) {
                $candidates[] = $author;
            }

            foreach ($candidates as $slug) {
                if ($slug === $writer || $this->isBlocked($slug, $writer)) {
                    continue;
                }

                $chance = $slug === $author ? 0.5 : 0.025 + (isset($this->follows[$slug.'>'.$writer]) ? 0.06 : 0.0);
                if ($this->has($writer, 'influencer')) {
                    $chance *= 1.8;
                }
                $liked = $rng->chance(min($chance, 0.9));
                $at = $this->after($commentTime, $slug, 60 * 24 * 4);
                if ($liked) {
                    $this->like($slug, 'comment', $comment->id, $at);
                }
            }
        }
    }

    private function slugOf(int $userId): string
    {
        return array_search($userId, $this->ids, true);
    }

    private function like(string $slug, string $type, int $id, CarbonImmutable $at): void
    {
        $key = $this->ids[$slug].':'.self::LIKE_TYPES[$type].':'.$id;
        if (isset($this->likeSet[$key])) {
            return;
        }

        $this->ctx->insertTracked('likes', [
            'user_id' => $this->ids[$slug],
            'likeable_id' => $id,
            'likeable_type' => self::LIKE_TYPES[$type],
            'created_at' => $at,
            'updated_at' => $at,
        ]);
        $this->likeSet[$key] = true;
    }

    // -- Salvos -----------------------------------------------------------------------------------------------------

    /**
     * @param  array<string, mixed>  $plan
     * @param  list<string>  $eligible
     */
    private function savePost(array $plan, Post $post, array $eligible, CarbonImmutable $time): void
    {
        $rng = $this->ctx->rng();
        $useful = in_array($plan['kind'], ['tip', 'gear', 'food', 'race_report', 'help', 'question'], true);
        $saves = $rng->chance($useful ? 0.5 : 0.08);
        $howMany = $rng->int(1, 3);
        $savers = $eligible === [] ? [] : $rng->pickMany($eligible, $howMany);
        if ($plan['privacy'] === 'private') {
            $savers = [$plan['slug']];
        }

        foreach ($savers as $slug) {
            $at = $this->after($time, $slug, 60 * 24 * 10);
            if (! $saves) {
                continue;
            }
            $key = $this->ids[$slug].':'.Post::class.':'.$post->id;
            if (isset($this->saveSet[$key])) {
                continue;
            }
            $this->ctx->insertTracked('saved_items', [
                'user_id' => $this->ids[$slug],
                'saved_item_id' => $post->id,
                'saved_item_type' => Post::class,
                'created_at' => $at,
                'updated_at' => $at,
            ]);
            $this->saveSet[$key] = true;
        }
    }

    // -- Pontos de ligação ------------------------------------------------------------------------------------------

    /**
     * O primeiro PR/conquista de uma iniciante (conta pública e sem bloqueio com o autor do comentário ríspido)
     * recebe o comentário de zombaria que serve de alvo de denúncia.
     *
     * @param  list<array<string, mixed>>  $plans
     */
    private function markBullyTarget(array &$plans): void
    {
        foreach ($plans as $index => $plan) {
            $slug = $plan['slug'];
            if ($plan['type'] === 'post'
                && in_array($plan['kind'], ['pr', 'achievement'], true)
                && $this->ctx->persona($slug)['level'] === 'iniciante'
                && $this->ctx->persona($slug)['sport'] === 'corrida de rua'
                && $plan['privacy'] === 'public'
                && ! isset($this->hidden[$slug])
                && ! $this->isBlocked($slug, 'felipe.araujo')
                && ! $this->isBlocked($slug, 'claudia.ribeiro')
                && $plan['when']->greaterThan($this->now->subDays(40))
                && $plan['slug'] !== 'felipe.araujo'
                && $this->joined['felipe.araujo']->lessThan($plan['when'])) {
                $plans[$index]['bully'] = true;

                return;
            }
        }
    }

    /**
     * O dono (super-admin) curte e salva alguns posts de quem ele segue, e as personas que o seguem curtem e
     * comentam os posts dele (se ele tiver). Nunca cria post nem comentário em nome dele.
     *
     * @param  list<array<string, mixed>>  $plans
     */
    private function ownerEngagement(array $plans): void
    {
        $rng = $this->ctx->rng();
        $owner = $this->ctx->owner();

        $followedByOwner = [];
        $followersOfOwner = [];
        if ($owner) {
            $slugOfId = array_flip($this->ids);
            foreach (DB::table('followers')->where('follower_id', $owner->id)->pluck('following_id') as $id) {
                if (isset($slugOfId[$id])) {
                    $followedByOwner[$slugOfId[$id]] = true;
                }
            }
            foreach (DB::table('followers')->where('following_id', $owner->id)->orderBy('id')->pluck('follower_id') as $id) {
                if (isset($slugOfId[$id])) {
                    $followersOfOwner[] = $slugOfId[$id];
                }
            }
        }

        $candidates = array_values(array_filter($plans, fn (array $plan) => $plan['privacy'] === 'public'
            && $plan['type'] === 'post'
            && ! isset($this->hidden[$plan['slug']])
            && ($owner === null || isset($followedByOwner[$plan['slug']]))));
        $liked = $rng->pickMany($candidates, 14);
        $saved = array_column($rng->pickMany($liked, 4), 'key');
        $times = [];
        foreach ($liked as $plan) {
            $times[$plan['key']] = [$rng->int(20, 60 * 24 * 3), $rng->int(20, 60 * 24 * 3)];
        }

        if ($owner) {
            foreach ($liked as $plan) {
                if ($this->ownerBlocked($owner->id, $plan['slug'])) {
                    continue;
                }
                $post = $plan['post'];
                $ownerSince = CarbonImmutable::instance($owner->created_at)->addHour();
                $postTime = CarbonImmutable::instance($post->created_at);
                $at = $this->humanize($postTime->addMinutes($times[$plan['key']][0]), $postTime);
                $at = $at->lessThan($ownerSince) ? ($ownerSince->greaterThan($this->now) ? $this->now : $ownerSince) : $at;
                $this->ownerLike($owner->id, $post->id, $at);
                if (in_array($plan['key'], $saved, true)) {
                    $this->ownerSave($owner->id, $post->id, $at->addMinutes($times[$plan['key']][1]));
                }
            }

            $this->engageOwnerPosts($owner->id, strtok($owner->name, ' ') ?: 'oi', $followersOfOwner);
        }
    }

    private function ownerBlocked(int $ownerId, string $slug): bool
    {
        $id = $this->ids[$slug];

        return DB::table('blocked_users')->where(fn ($q) => $q->where('user_id', $ownerId)->where('blocked_user_id', $id))
            ->orWhere(fn ($q) => $q->where('user_id', $id)->where('blocked_user_id', $ownerId))->exists();
    }

    private function ownerLike(int $ownerId, int $postId, CarbonImmutable $at): void
    {
        $key = $ownerId.':'.Post::class.':'.$postId;
        if (! isset($this->likeSet[$key]) && ! DB::table('likes')->where('user_id', $ownerId)->where('likeable_id', $postId)->where('likeable_type', Post::class)->exists()) {
            $this->ctx->insertTracked('likes', ['user_id' => $ownerId, 'likeable_id' => $postId, 'likeable_type' => Post::class, 'created_at' => $at, 'updated_at' => $at]);
        }
        $this->likeSet[$key] = true;
    }

    private function ownerSave(int $ownerId, int $postId, CarbonImmutable $at): void
    {
        $at = $at->greaterThan($this->now) ? $this->now : $at;
        if (! DB::table('saved_items')->where('user_id', $ownerId)->where('saved_item_id', $postId)->where('saved_item_type', Post::class)->exists()) {
            $this->ctx->insertTracked('saved_items', ['user_id' => $ownerId, 'saved_item_id' => $postId, 'saved_item_type' => Post::class, 'created_at' => $at, 'updated_at' => $at]);
        }
    }

    /**
     * Curtidas e alguns comentários das personas que seguem o dono nos posts públicos dele.
     *
     * @param  list<string>  $followers
     */
    private function engageOwnerPosts(int $ownerId, string $ownerFirst, array $followers): void
    {
        $rng = $this->ctx->rng();
        $posts = Post::where('user_id', $ownerId)->where('type', 'post')->whereIn('privacy', ['public', 'friends'])
            ->where('created_at', '>=', $this->now->subDays(120))->orderBy('id')->limit(12)->get();

        foreach ($posts as $post) {
            $time = CarbonImmutable::instance($post->created_at);
            foreach ($followers as $slug) {
                if (isset($this->hidden[$slug]) || $this->ownerBlocked($ownerId, $slug) || $this->joined[$slug]->greaterThan($time)) {
                    continue;
                }
                $liked = $rng->chance(0.6);
                $commented = $rng->chance(0.25);
                $at = $this->after($time, $slug, 60 * 24 * 3);
                $body = FeedTalk::genericComment($rng, 'plain', $ownerFirst);
                if ($liked && ! DB::table('likes')->where('user_id', $this->ids[$slug])->where('likeable_id', $post->id)->where('likeable_type', Post::class)->exists()) {
                    $this->ctx->insertTracked('likes', ['user_id' => $this->ids[$slug], 'likeable_id' => $post->id, 'likeable_type' => Post::class, 'created_at' => $at, 'updated_at' => $at]);
                }
                if ($commented) {
                    $this->persistComment($post, $slug, $body, null, $at->addMinutes(7));
                }
            }
        }
    }

    // -- Stories ----------------------------------------------------------------------------------------------------

    /**
     * Histórias ativas (últimas ~20h, ainda dentro das 24h de validade) de uns doze perfis e algumas já expiradas
     * dos últimos dias. Perfis banidos/suspensos ou de privacidade `private` não publicam.
     */
    private function createStories(): void
    {
        $rng = $this->ctx->rng();
        $images = $this->ctx->images();
        $categories = ['scenery_sunrise' => 3, 'run_road' => 3, 'food_healthy' => 2, 'shoes_gear' => 1.5];

        $eligible = array_values(array_filter(array_keys($this->ids), fn (string $slug) => ! isset($this->hidden[$slug])
            && $this->ctx->persona($slug)['privacy'] !== 'private'));
        $influencers = array_values(array_filter($eligible, fn (string $slug) => $this->has($slug, 'influencer')));
        $others = array_values(array_diff($eligible, $influencers));
        $active = array_flip([...$influencers, ...$rng->pickMany($others, 10)]);
        $old = array_flip($rng->pickMany($others, 5));

        foreach ($this->ctx->personas() as $slug => $persona) {
            $activeCount = $this->has($slug, 'influencer') ? $rng->int(2, 4) : $rng->int(1, 3);
            $oldCount = $rng->int(1, 2);

            $moments = [];
            for ($n = 0; $n < $activeCount; $n++) {
                $candidates = [];
                for ($attempt = 0; $attempt < 8; $attempt++) {
                    $candidates[] = $this->now->subMinutes($rng->int(25, 1180));
                }
                $valid = array_values(array_filter($candidates, fn (CarbonImmutable $moment) => $moment->hour >= 6 && $moment->hour <= 22));
                $moments[] = $valid[0] ?? $candidates[0];
            }
            sort($moments);

            $selected = [];
            foreach (isset($active[$slug]) ? $moments : [] as $created) {
                $selected[] = [$created, 'active'];
            }
            for ($n = 0; $n < $oldCount; $n++) {
                $created = $this->ctx->moment(6, 2);
                if (isset($old[$slug])) {
                    $selected[] = [$created, 'old'];
                }
            }

            foreach ($selected as $index => [$created, $state]) {
                $category = (string) $rng->weighted($categories);
                if ($created->lessThan($this->joined[$slug]->addHour())) {
                    continue;
                }

                $url = $images->pick($category, $slug.'-story-'.$state.'-'.$index, 'stories')['url'];
                $story = Story::where('user_id', $this->ids[$slug])->where('image_url', $url)->first();
                if (! $story) {
                    $story = new Story(['user_id' => $this->ids[$slug], 'image_url' => $url, 'expires_at' => $created->addHours(24)]);
                    $story->forceFill(['created_at' => $created, 'updated_at' => $created])->save();
                }
                $this->ctx->track($story);
            }
        }
    }
}
