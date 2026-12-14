<?php

namespace Database\Seeders\Showcase\Modules;

use App\Models\Club;
use App\Models\Post;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\Showcase\ShowcaseContext;
use Database\Seeders\Showcase\ShowcaseModule;
use Database\Seeders\Showcase\Support\ClubsData;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Clubes demo: 14 clubes (públicos e privados) com criador/admins coerentes com a cidade das personas, membros com
 * papéis (creator/admin/member), pedidos de entrada dos clubes privados (pendentes, aprovados e recusados), treinos em
 * grupo (ClubEvent) com confirmações de presença e posts do feed de cada clube (`posts.feed_type` = id do clube, como
 * o app grava). O dono (super-admin) entra como membro de 3 clubes públicos e de 1 privado (pedido aprovado) e tem um
 * pedido pendente em outro privado: só linhas novas, registradas para o purge; o perfil dele nunca é tocado.
 */
class ClubsModule extends ShowcaseModule
{
    /** Clubes públicos em que o dono é membro, com há quantos dias entrou. */
    private const OWNER_PUBLIC = ['iniciantes-em-movimento' => 52, 'ibirapuera-runners' => 33, 'maratonistas-42k' => 75];

    /** Clube privado com pedido do dono pendente (há quantos dias pediu). */
    private const OWNER_PENDING = ['pace-certo-assessoria' => 2];

    /** Clube privado em que o pedido do dono foi aprovado (há quantos dias pediu). */
    private const OWNER_APPROVED = ['amazonia-run' => 15];

    private const ATTENDANCE_RATE = ['training' => [0.55, 0.85], 'long' => [0.4, 0.7], 'race' => [0.3, 0.6], 'social' => [0.5, 0.9]];

    public function name(): string
    {
        return 'clubs';
    }

    public function dependsOn(): array
    {
        return ['users'];
    }

    public function run(ShowcaseContext $ctx): void
    {
        $users = $ctx->users();
        $plans = $this->plan($ctx, $users);

        DB::transaction(fn () => $this->write($ctx, $plans, $users, $ctx->owner()));
    }

    // -- Planejamento (todos os sorteios, sem tocar no banco) ----------------------------------------------------------

    /**
     * @param  Collection<string, User>  $users
     * @return list<array<string, mixed>>
     */
    private function plan(ShowcaseContext $ctx, Collection $users): array
    {
        $blocked = $this->blockedPairs($users);
        $plans = [];

        foreach (ClubsData::clubs() as $def) {
            $plans[] = $this->planClub($ctx, $def, $users, $blocked);
        }

        return $plans;
    }

    /**
     * @param  array<string, mixed>  $def
     * @param  Collection<string, User>  $users
     * @param  array<string, true>  $blocked  pares `a|b` (nos dois sentidos) com bloqueio entre as contas
     * @return array<string, mixed>
     */
    private function planClub(ShowcaseContext $ctx, array $def, Collection $users, array $blocked): array
    {
        $rng = $ctx->rng();
        $personas = $ctx->personas();
        $images = $ctx->images();
        $creator = $def['creator'];

        $age = $rng->int($def['age'][0], $def['age'][1]);
        $age = min($age, max(5, $personas[$creator]['joined_days_ago'] - 2));
        $createdAt = $ctx->moment($age, $age);

        $cover = $images->pick($def['cover'], $def['key'].'-cover', 'clubs', 'cover')['path'];
        $avatar = $images->pick('club_group', $def['key'].'-avatar', 'clubs', 'avatar')['path'];

        // Afinidade de cada pessoa com o clube (cidade, esporte, nível) mais um sorteio; contas banidas/suspensas ficam de fora.
        $scores = [];
        foreach ($personas as $slug => $persona) {
            $noise = $rng->float(0, 1);
            if (in_array($persona['status'], ['banned', 'suspended'], true) || (($def['women_only'] ?? false) && $persona['gender'] !== 'female')) {
                continue;
            }

            $score = $noise;
            $score += match (true) {
                in_array($persona['city'], $def['home'], true) => 3.0,
                $this->sameRegion($persona['city'], $def['home']) => 1.5,
                default => 0.0,
            };
            $score += in_array($persona['sport'], $def['sports'], true) ? 1.2 : 0.0;
            $score += ($def['levels'] ?? null) && in_array($persona['level'], $def['levels'], true) ? $def['level_bonus'] : 0.0;
            $scores[$slug] = $score;
        }
        uksort($scores, fn ($a, $b) => $scores[$b] <=> $scores[$a] ?: strcmp($a, $b));
        $size = $rng->int($def['size'][0], $def['size'][1]);

        // Equipe (criador + admins sem bloqueio entre si) e membros até completar o tamanho, sem pares bloqueados.
        $staff = [$creator];
        foreach ($def['admins'] as $admin) {
            if (! $this->conflicts($blocked, $admin, $staff)) {
                $staff[] = $admin;
            }
        }
        $in = $staff;
        $rest = [];
        foreach (array_keys($scores) as $slug) {
            if (in_array($slug, $staff, true)) {
                continue;
            }
            $local = ! ($def['strict'] ?? false) || in_array($personas[$slug]['city'], $def['home'], true);
            if (count($in) < $size && $local && ! $this->conflicts($blocked, $slug, $in)) {
                $in[] = $slug;
            } else {
                $rest[] = $slug;
            }
        }

        $members = [];
        foreach ($in as $slug) {
            $members[$slug] = [
                'slug' => $slug,
                'role' => $slug === $creator ? 'creator' : (in_array($slug, $staff, true) ? 'admin' : 'member'),
                'joinedAt' => match (true) {
                    $slug === $creator => $createdAt,
                    in_array($slug, $staff, true) => $this->notBefore($ctx, $ctx->moment(max(1, $age - 1), max(0, $age - 6)), $users[$slug]),
                    default => $this->notBefore($ctx, $ctx->moment(max(1, $age - 1), 0), $users[$slug]),
                },
            ];
        }
        $admins = array_values(array_diff($staff, [$creator]));

        $plan = [
            'def' => $def,
            'key' => $def['key'],
            'createdAt' => $createdAt,
            'cover' => $cover,
            'avatar' => $avatar,
            'members' => array_values($members),
            'staff' => $staff,
            'requests' => $def['public'] ? [] : $this->planRequests($ctx, $def, $users, $blocked, $members, $staff, $rest),
        ];

        // O dono: membro de alguns clubes públicos e do privado cujo pedido foi aprovado.
        $plan['owner'] = null;
        $ownerDays = self::OWNER_PUBLIC[$def['key']] ?? self::OWNER_APPROVED[$def['key']] ?? null;
        if ($ownerDays !== null) {
            $joinedAt = $ctx->daysAgo(max(1, min($ownerDays - (isset(self::OWNER_APPROVED[$def['key']]) ? 1 : 0), $age - 2)), 8, 40 + ($age % 20));
            $plan['owner'] = ['joinedAt' => $joinedAt, 'requestedAt' => isset(self::OWNER_APPROVED[$def['key']]) ? $joinedAt->subHours(20) : null];
        }
        if (isset(self::OWNER_PENDING[$def['key']])) {
            $plan['owner'] = ['pendingAt' => $ctx->daysAgo(self::OWNER_PENDING[$def['key']], 19, 12)];
        }

        $plan['events'] = $this->planEvents($ctx, $def, $plan, $members, $staff, $admins, $age);
        $plan['posts'] = $this->planPosts($ctx, $def, $createdAt, $members, $staff, $admins, $creator);

        return $plan;
    }

    /**
     * Pedidos de entrada de um clube privado: aprovados (quem entrou), pendentes e recusados (os próximos da fila
     * de afinidade). A recusa mais recente é de menos de 7 dias (ainda sem poder pedir de novo); as outras, mais antigas.
     *
     * @param  array<string, true>  $blocked
     * @param  array<string, array<string, mixed>>  $members
     * @param  list<string>  $staff
     * @param  list<string>  $rest
     * @return list<array<string, mixed>>
     */
    private function planRequests(ShowcaseContext $ctx, array $def, Collection $users, array $blocked, array $members, array $staff, array $rest): array
    {
        $rng = $ctx->rng();
        $personas = $ctx->personas();
        $requests = [];

        foreach ($members as $slug => $member) {
            $hoursBefore = $rng->int(1, 48);
            $decider = $rng->pick($staff);
            if ($member['role'] !== 'member') {
                continue;
            }
            $requests[] = [
                'slug' => $slug, 'status' => 'approved', 'decidedBy' => $decider, 'decidedAt' => $member['joinedAt'],
                'createdAt' => $this->notBefore($ctx, $member['joinedAt']->subHours($hoursBefore), $users[$slug], 1),
            ];
        }

        $pendingCount = $rng->int($def['requests']['pending'][0], $def['requests']['pending'][1]);
        $rejectedCount = $rng->int($def['requests']['rejected'][0], $def['requests']['rejected'][1]);
        $candidates = array_values(array_filter($rest, fn ($slug) => ! $this->conflicts($blocked, $slug, $staff)));

        $pending = array_slice($candidates, 0, $pendingCount);
        foreach ($pending as $slug) {
            $requests[] = ['slug' => $slug, 'status' => 'pending', 'decidedBy' => null, 'decidedAt' => null,
                'createdAt' => $this->notBefore($ctx, $ctx->moment(10, 0), $users[$slug], 1)];
        }

        $recent = true;
        $rejected = array_slice(array_values(array_filter(array_slice($candidates, $pendingCount), fn ($slug) => $personas[$slug]['joined_days_ago'] > 12)), 0, $rejectedCount);
        foreach ($rejected as $slug) {
            $decidedAt = $recent ? $ctx->moment(6, 1) : $ctx->moment(45, 8);
            $hoursBefore = $rng->int(2, 30);
            $decider = $rng->pick($staff);
            $recent = false;
            $requests[] = ['slug' => $slug, 'status' => 'rejected', 'decidedBy' => $decider, 'decidedAt' => $decidedAt,
                'createdAt' => $decidedAt->subHours($hoursBefore)];
        }

        return $requests;
    }

    /**
     * Treinos em grupo do clube e as presenças. Só quem já era membro na época (e sem bloqueios, pois os membros já
     * são filtrados) confirma; evento passado tem check-in na maioria, o cancelado mantém quem já tinha confirmado.
     *
     * @param  array<string, mixed>  $plan
     * @param  array<string, array<string, mixed>>  $members
     * @param  list<string>  $staff
     * @param  list<string>  $admins
     * @return list<array<string, mixed>>
     */
    private function planEvents(ShowcaseContext $ctx, array $def, array $plan, array $members, array $staff, array $admins, int $age): array
    {
        $rng = $ctx->rng();
        $now = $ctx->now();
        $events = [];
        $ownerFutureDone = false;
        $ownerPastDone = false;
        $ownerJoinedAt = $plan['owner']['joinedAt'] ?? null;

        foreach ($def['events'] as $spec) {
            $startsAt = $this->startsAt($ctx, $spec);
            $past = $startsAt->lessThanOrEqualTo($now);
            $cancelled = ($spec['status'] ?? 'scheduled') === 'cancelled';

            $createdAt = $this->plausible($startsAt->subDays($rng->int(4, 16))->subMinutes($rng->int(0, 600)));
            $createdAt = $this->between($createdAt, $plan['createdAt']->addDay(), $now->subHours(2));
            $by = $spec['by'] === 'admin' ? $rng->pick($admins ?: [$def['creator']]) : $def['creator'];

            $rate = self::ATTENDANCE_RATE[$spec['kind']];
            $rate = $rng->float($rate[0], $rate[1]) * ($cancelled ? 0.6 : 1.0);
            $order = $rng->shuffle(array_keys($members));
            $rolls = [];
            $fractions = [];
            foreach ($order as $slug) {
                $rolls[$slug] = $rng->float(0, 1);
                $fractions[$slug] = $rng->float(0, 1);
            }

            $cutoff = $past ? $startsAt->subDay() : $now;
            $eligible = array_values(array_filter($order, fn ($slug) => $members[$slug]['joinedAt']->lessThan($cutoff)));
            $count = max(2, (int) round(count($eligible) * $rate));
            if (isset($spec['cap'])) {
                $count = ($spec['full'] ?? false) ? $spec['cap'] : min($count, $spec['cap']);
            }
            $count = min($count, count($eligible));

            // O autor do evento (se já era membro) confirma primeiro.
            $chosen = array_slice(array_values(array_unique([...(in_array($by, $eligible, true) ? [$by] : []), ...$eligible])), 0, $count);
            $attendees = [];
            foreach ($chosen as $slug) {
                $from = $this->between($createdAt, $members[$slug]['joinedAt']->addHour(), $now);
                $to = $this->between($startsAt->subHour(), $from, $now);
                $at = $from->addSeconds((int) (($to->getTimestamp() - $from->getTimestamp()) * $fractions[$slug] ** 1.5));
                $attendees[] = [
                    'slug' => $slug,
                    'status' => $past && ! $cancelled && $rolls[$slug] < 0.82 ? 'checked_in' : 'going',
                    'createdAt' => $this->between($this->plausible($at), $from, $to),
                ];
            }

            // O dono confirma o próximo treino (e fez check-in no último que já passou) dos clubes em que é membro.
            $owner = null;
            if ($ownerJoinedAt !== null && ! $cancelled) {
                if (! $past && ! $ownerFutureDone && ! ($spec['full'] ?? false)) {
                    $ownerFutureDone = true;
                    $owner = ['status' => 'going', 'createdAt' => $this->between($createdAt->addDay(), $ownerJoinedAt->addHour(), $now)];
                } elseif ($past && ! $ownerPastDone && $ownerJoinedAt->lessThan($startsAt->subDay())) {
                    $ownerPastDone = true;
                    $owner = ['status' => 'checked_in', 'createdAt' => $this->between($startsAt->subDays(2), $ownerJoinedAt->addHour(), $startsAt->subHour())];
                }
            }

            $events[] = [
                'spec' => $spec, 'key' => $def['key'].':'.$spec['key'], 'by' => $by, 'startsAt' => $startsAt,
                'createdAt' => $createdAt, 'attendees' => $attendees, 'owner' => $owner,
            ];
        }

        return $events;
    }

    /**
     * Posts do feed do clube: o autor (equipe ou membro) já precisa ser membro na data do post.
     *
     * @param  array<string, array<string, mixed>>  $members
     * @param  list<string>  $staff
     * @param  list<string>  $admins
     * @return list<array<string, mixed>>
     */
    private function planPosts(ShowcaseContext $ctx, array $def, CarbonImmutable $createdAt, array $members, array $staff, array $admins, string $creator): array
    {
        $rng = $ctx->rng();
        $now = $ctx->now();
        $others = array_values(array_diff(array_keys($members), $staff));
        $posts = [];

        foreach ($def['posts'] as $index => $spec) {
            $author = match ($spec['by']) {
                'creator' => $creator,
                'admin' => $rng->pick($admins ?: [$creator]),
                default => $rng->pick($others ?: [$creator]),
            };

            $since = max($members[$author]['joinedAt']->getTimestamp(), $createdAt->getTimestamp());
            $available = max(1, (int) floor(($now->getTimestamp() - $since) / 86400));
            $newest = min($spec['days'][0], $available);
            $at = $ctx->moment(min($spec['days'][1], $available), $newest);
            $at = $this->between($at, CarbonImmutable::createFromTimestamp($since)->addHour(), $now);

            $photo = $spec['photo'] ? $ctx->images()->pick($spec['photo'], $def['key'].'-post-'.($index + 1), 'posts')['url'] : null;

            $posts[] = ['key' => $def['key'].':'.($index + 1), 'author' => $author, 'text' => $spec['text'], 'media' => $photo ? [$photo] : [], 'createdAt' => $at];
        }

        return $posts;
    }

    // -- Gravação (idempotente) -----------------------------------------------------------------------------------------

    /**
     * @param  list<array<string, mixed>>  $plans
     * @param  Collection<string, User>  $users
     */
    private function write(ShowcaseContext $ctx, array $plans, Collection $users, ?User $owner): void
    {
        $clubKeys = $this->keyed($ctx, 'clubs');
        $eventKeys = $this->keyed($ctx, 'club_events');
        $postKeys = $this->keyed($ctx, 'posts');

        foreach ($plans as $plan) {
            $def = $plan['def'];
            $creator = $users[$def['creator']];
            $creatorCity = $ctx->persona($def['creator']);

            $club = isset($clubKeys[$plan['key']]) ? Club::find($clubKeys[$plan['key']]) : null;
            if ($club === null) {
                $club = new Club([
                    'name' => $def['name'],
                    'description' => $def['description'],
                    'city' => $creatorCity['city'],
                    'state' => $creatorCity['state'],
                    'image' => $plan['cover'],
                    'avatar' => $plan['avatar'],
                    'category' => $def['category'],
                    'is_public' => $def['public'],
                    'creator_id' => $creator->id,
                    'creator_name' => $creator->name,
                    'members_count' => 0,
                    'followers_count' => 0,
                ]);
                $club->forceFill(['created_at' => $plan['createdAt'], 'updated_at' => $plan['createdAt']])->save();
                $ctx->track('clubs', $club->id, ['key' => $plan['key']]);
            } else {
                // Fotos só entram se o clube ainda não tem uma (não sobrescreve o que alguém tenha trocado).
                $club->image = $club->image ?: $plan['cover'];
                $club->avatar = $club->avatar ?: $plan['avatar'];
                $club->save();
            }

            $this->writeMembers($ctx, $club, $plan, $users, $owner);
            $this->writeRequests($ctx, $club, $plan, $users, $owner);
            $this->writeEvents($ctx, $club, $plan, $users, $owner, $eventKeys);
            $this->writePosts($ctx, $club, $plan, $users, $postKeys);

            $count = DB::table('club_user')->where('club_id', $club->id)->count();
            $club->forceFill(['members_count' => $count, 'followers_count' => $count])->save();
        }
    }

    /** @param  array<string, mixed>  $plan */
    private function writeMembers(ShowcaseContext $ctx, Club $club, array $plan, Collection $users, ?User $owner): void
    {
        $present = DB::table('club_user')->where('club_id', $club->id)->pluck('user_id')->all();

        $rows = array_map(fn ($member) => [$users[$member['slug']]->id, $member['role'], $member['joinedAt']], $plan['members']);
        if ($owner && isset($plan['owner']['joinedAt'])) {
            $rows[] = [$owner->id, 'member', $plan['owner']['joinedAt']];
        }

        foreach ($rows as [$userId, $role, $joinedAt]) {
            if (in_array($userId, $present, true)) {
                continue;
            }
            $ctx->insertTracked('club_user', [
                'user_id' => $userId, 'club_id' => $club->id, 'role' => $role,
                'created_at' => $joinedAt, 'updated_at' => $joinedAt,
            ]);
        }
    }

    /** @param  array<string, mixed>  $plan */
    private function writeRequests(ShowcaseContext $ctx, Club $club, array $plan, Collection $users, ?User $owner): void
    {
        $requests = array_map(fn ($request) => [
            'userId' => $users[$request['slug']]->id,
            'status' => $request['status'],
            'decidedBy' => $request['decidedBy'] ? $users[$request['decidedBy']]->id : null,
            'decidedAt' => $request['decidedAt'],
            'createdAt' => $request['createdAt'],
        ], $plan['requests']);

        if ($owner && isset($plan['owner']['pendingAt'])) {
            $requests[] = ['userId' => $owner->id, 'status' => 'pending', 'decidedBy' => null, 'decidedAt' => null, 'createdAt' => $plan['owner']['pendingAt']];
        }
        if ($owner && isset($plan['owner']['requestedAt'])) {
            $requests[] = [
                'userId' => $owner->id, 'status' => 'approved', 'decidedBy' => $users[$plan['def']['creator']]->id,
                'decidedAt' => $plan['owner']['joinedAt'], 'createdAt' => $plan['owner']['requestedAt'],
            ];
        }

        foreach ($requests as $request) {
            // Uma solicitação por pessoa e clube; quem já é membro (ou já pediu) não ganha outra.
            $exists = DB::table('club_join_requests')->where('club_id', $club->id)->where('user_id', $request['userId'])->exists();
            $member = DB::table('club_user')->where('club_id', $club->id)->where('user_id', $request['userId'])->exists();
            if ($exists || ($member && $request['status'] !== 'approved')) {
                continue;
            }

            $ctx->insertTracked('club_join_requests', [
                'club_id' => $club->id, 'user_id' => $request['userId'], 'status' => $request['status'],
                'decided_by' => $request['decidedBy'], 'decided_at' => $request['decidedAt'],
                'created_at' => $request['createdAt'], 'updated_at' => $request['decidedAt'] ?? $request['createdAt'],
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $plan
     * @param  array<string, int>  $eventKeys
     */
    private function writeEvents(ShowcaseContext $ctx, Club $club, array $plan, Collection $users, ?User $owner, array &$eventKeys): void
    {
        foreach ($plan['events'] as $event) {
            $spec = $event['spec'];
            $eventId = $eventKeys[$event['key']] ?? null;

            if ($eventId === null) {
                $eventId = DB::table('club_events')->insertGetId([
                    'club_id' => $club->id,
                    'creator_id' => $users[$event['by']]->id,
                    'title' => $spec['title'],
                    'description' => $spec['description'],
                    'starts_at' => $event['startsAt'],
                    'location_name' => $spec['place'],
                    'latitude' => $spec['lat'],
                    'longitude' => $spec['lng'],
                    'distance_km' => $spec['km'],
                    'pace_note' => $spec['pace'],
                    'status' => $spec['status'] ?? 'scheduled',
                    'created_at' => $event['createdAt'],
                    'updated_at' => $event['createdAt'],
                ]);
                $ctx->track('club_events', $eventId, ['key' => $event['key']]);
                $eventKeys[$event['key']] = $eventId;
            }

            $rows = array_map(fn ($attendee) => [$users[$attendee['slug']]->id, $attendee['status'], $attendee['createdAt']], $event['attendees']);
            if ($owner && $event['owner']) {
                $rows[] = [$owner->id, $event['owner']['status'], $event['owner']['createdAt']];
            }

            foreach ($rows as [$userId, $status, $at]) {
                if (DB::table('club_event_attendees')->where('club_event_id', $eventId)->where('user_id', $userId)->exists()) {
                    continue;
                }
                $ctx->insertTracked('club_event_attendees', [
                    'club_event_id' => $eventId, 'user_id' => $userId, 'status' => $status,
                    'created_at' => $at, 'updated_at' => $at,
                ]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $plan
     * @param  array<string, int>  $postKeys
     */
    private function writePosts(ShowcaseContext $ctx, Club $club, array $plan, Collection $users, array &$postKeys): void
    {
        foreach ($plan['posts'] as $item) {
            if (isset($postKeys[$item['key']])) {
                continue;
            }

            $post = new Post([
                'user_id' => $users[$item['author']]->id,
                'content' => $item['text'],
                'type' => 'post',
                'media' => $item['media'],
                // O app grava o id do clube em feed_type; clube privado não vaza para as linhas do tempo públicas.
                'feed_type' => (string) $club->id,
                'privacy' => $club->is_public ? 'public' : 'friends',
            ]);
            $post->forceFill(['created_at' => $item['createdAt'], 'updated_at' => $item['createdAt']])->save();
            $ctx->track('posts', $post->id, ['key' => $item['key']]);
            $postKeys[$item['key']] = $post->id;
        }
    }

    // -- Utilitários ------------------------------------------------------------------------------------------------------

    /**
     * Registros já criados por este módulo em `$table`, pela chave estável gravada em `extra` (as datas dependem do
     * "hoje" da execução, então a chave natural não pode ser a data). Registro apagado do banco sai do registro.
     *
     * @return array<string, int>
     */
    private function keyed(ShowcaseContext $ctx, string $table): array
    {
        $keyed = [];
        $rows = DB::table('showcase_records')->where('module', $ctx->module())->where('table_name', $table)->orderBy('id')->get(['record_id', 'extra']);

        foreach ($rows as $row) {
            $key = json_decode((string) $row->extra, true)['key'] ?? null;
            if ($key === null) {
                continue;
            }
            if (DB::table($table)->where('id', $row->record_id)->exists()) {
                $keyed[$key] = (int) $row->record_id;
            } else {
                $ctx->untrack($table, $row->record_id);
            }
        }

        return $keyed;
    }

    /**
     * @param  Collection<string, User>  $users
     * @return array<string, true>
     */
    private function blockedPairs(Collection $users): array
    {
        $slugById = $users->mapWithKeys(fn (User $user, string $slug) => [$user->id => $slug])->all();
        $ids = array_keys($slugById);
        $pairs = [];

        $rows = DB::table('blocked_users')->whereIn('user_id', $ids)->whereIn('blocked_user_id', $ids)->get(['user_id', 'blocked_user_id']);
        foreach ($rows as $row) {
            $a = $slugById[$row->user_id];
            $b = $slugById[$row->blocked_user_id];
            $pairs[$a.'|'.$b] = $pairs[$b.'|'.$a] = true;
        }

        return $pairs;
    }

    /** A cidade fica na mesma macrorregião de alguma das cidades de afinidade do clube? */
    private function sameRegion(string $city, array $home): bool
    {
        $region = ClubsData::REGIONS[$city] ?? null;

        return $region !== null && in_array($region, array_map(fn ($c) => ClubsData::REGIONS[$c] ?? null, $home), true);
    }

    /**
     * @param  array<string, true>  $blocked
     * @param  list<string>  $others
     */
    private function conflicts(array $blocked, string $slug, array $others): bool
    {
        foreach ($others as $other) {
            if (isset($blocked[$slug.'|'.$other])) {
                return true;
            }
        }

        return false;
    }

    /** Dia e hora do treino: `week` 0 = próxima ocorrência do dia da semana (amanhã ou depois); negativo = já passou. */
    private function startsAt(ShowcaseContext $ctx, array $spec): CarbonImmutable
    {
        $day = $ctx->now()->startOfDay()->addDay();
        while ($day->dayOfWeekIso !== $spec['weekday']) {
            $day = $day->addDay();
        }

        $startsAt = $day->addDays(7 * $spec['week'])->setTime($spec['hour'], $spec['minute']);
        while ($spec['week'] < 0 && $startsAt->greaterThan($ctx->now()->subHours(4))) {
            $startsAt = $startsAt->subDays(7);
        }

        return $startsAt;
    }

    /** Depois da criação da conta (e nunca no futuro). */
    private function notBefore(ShowcaseContext $ctx, CarbonImmutable $at, User $user, int $hours = 3): CarbonImmutable
    {
        return $this->between($at, CarbonImmutable::instance($user->created_at)->addHours($hours), $ctx->now());
    }

    /** Limita `$at` ao intervalo; se o intervalo estiver invertido, vale o mínimo. */
    private function between(CarbonImmutable $at, CarbonImmutable $min, CarbonImmutable $max): CarbonImmutable
    {
        $at = $at->greaterThan($max) ? $max : $at;

        return $at->lessThan($min) ? $min : $at;
    }

    /** Evita horários de madrugada para ações de pessoas (criar evento, confirmar presença). */
    private function plausible(CarbonImmutable $at): CarbonImmutable
    {
        return match (true) {
            $at->hour < 6 => $at->addHours(9),
            $at->hour >= 23 => $at->subHours(4),
            default => $at,
        };
    }
}
