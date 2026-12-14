<?php

namespace Database\Seeders\Showcase\Modules;

use Carbon\CarbonImmutable;
use Database\Seeders\Showcase\Personas;
use Database\Seeders\Showcase\ShowcaseContext;
use Database\Seeders\Showcase\ShowcaseModule;
use Database\Seeders\Showcase\ShowcaseRng;
use Database\Seeders\Showcase\Support\ChatPdf;
use Database\Seeders\Showcase\Support\ChatScripts;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Conversas diretas (DM) entre as personas e entre algumas delas e o dono (super-admin): ~46 conversas demo mais 8
 * com o dono (2-3 com mensagens não lidas para o badge do app). Não existe chat em grupo no produto.
 *
 * Cada conversa junta "episódios" (combinar treino, dica de tênis, parabéns por recorde, plano de treino...) escritos em
 * `Support/ChatScripts`; aqui ficam o sorteio de pares, as datas, a leitura, os anexos (fotos e PDFs fictícios),
 * as conversas arquivadas/silenciadas e o respeito aos bloqueios (uma conversa que antecede um bloqueio é plausível).
 *
 * As mensagens entram por `insertTracked` (query builder): como no `MessageController`, o broadcast é um `broadcast()`
 * explícito, então nada é emitido. Imagens seguem o formato do controller (`messages/images/`, `file_path` com
 * `storage/`); em mensagem de imagem o `content` leva a legenda (o app mostra na prévia da lista).
 */
class ChatModule extends ShowcaseModule
{
    private const DEMO_CONVERSATIONS = 46;

    private const MAX_PER_PERSON = 6;

    private const MAX_MESSAGES = 60;

    /** Horário das conversas (peso por hora): mais à noite e ao almoço, nada de madrugada. */
    private const CHAT_HOURS = [7 => 2, 8 => 3, 9 => 3, 10 => 3, 11 => 3, 12 => 5, 13 => 4, 14 => 3, 15 => 3, 16 => 3, 17 => 5, 18 => 6, 19 => 7, 20 => 8, 21 => 8, 22 => 5, 23 => 2];

    /** Intervalo (segundos) por código de pausa entre falas. */
    private const GAPS = ['b' => [20, 150], 'f' => [60, 480], 'n' => [480, 3000], 's' => [5400, 25200], 'd' => [10800, 32400], 'x' => [50400, 108000]];

    public function name(): string
    {
        return 'chat';
    }

    public function dependsOn(): array
    {
        return ['users'];
    }

    public function run(ShowcaseContext $ctx): void
    {
        $specs = [...$this->planDemoConversations($ctx), ...$this->planOwnerConversations($ctx)];

        foreach ($specs as $spec) {
            $this->conversation($ctx, $spec);
        }
    }

    // -- Planejamento: quem conversa com quem ------------------------------------------------------------------------

    /** @return list<array<string, mixed>> */
    private function planDemoConversations(ShowcaseContext $ctx): array
    {
        $rng = $ctx->rng();
        $personas = $ctx->personas();
        $blocks = $this->blocks($ctx);

        $eligible = array_values(array_filter(
            $personas,
            fn (array $p) => $p['status'] === 'active' && ! in_array('new_account', $p['traits'], true),
        ));

        $weights = [];
        $pairs = [];
        foreach ($eligible as $i => $a) {
            foreach (array_slice($eligible, $i + 1) as $b) {
                $key = $a['slug'].'|'.$b['slug'];
                $pairs[$key] = [$a['slug'], $b['slug']];
                $weights[$key] = 1.0
                    + ($a['city'] === $b['city'] ? 4.0 : 0.0)
                    + ($a['sport'] === $b['sport'] ? 2.0 : 0.0)
                    + ($a['level'] === $b['level'] ? 1.0 : 0.0)
                    + (in_array('influencer', $a['traits'], true) || in_array('influencer', $b['traits'], true) ? 1.5 : 0.0)
                    + (in_array('moderator', $a['traits'], true) || in_array('moderator', $b['traits'], true) ? 1.0 : 0.0);
            }
        }

        // Pares bloqueados não conversam (a não ser na conversa antiga planejada abaixo).
        foreach (array_keys($pairs) as $key) {
            if (isset($blocks[$this->pairKey(...$pairs[$key])])) {
                unset($weights[$key]);
            }
        }

        $count = [];
        $specs = [];
        for ($n = 0; $n < self::DEMO_CONVERSATIONS; $n++) {
            $current = [];
            foreach ($weights as $key => $weight) {
                [$a, $b] = $pairs[$key];
                $current[$key] = ($count[$a] ?? 0) >= self::MAX_PER_PERSON || ($count[$b] ?? 0) >= self::MAX_PER_PERSON
                    ? 0.0
                    : $weight * (isset($count[$a]) ? 1.0 : 2.2) * (isset($count[$b]) ? 1.0 : 2.2);
            }
            if (array_sum($current) <= 0) {
                break;
            }

            $key = (string) $rng->weighted($current);
            [$a, $b] = $pairs[$key];
            unset($weights[$key]);
            $count[$a] = ($count[$a] ?? 0) + 1;
            $count[$b] = ($count[$b] ?? 0) + 1;
            $specs[] = ['a' => $a, 'b' => $b, 'hot' => $rng->chance(0.1)];
        }

        // A conta nova ganha as boas-vindas da moderadora e responde a uma influenciadora.
        $newcomer = Personas::withTrait('new_account')[0];
        $moderator = Personas::withTrait('moderator')[0];
        $influencer = $rng->pick(Personas::withTrait('influencer'));
        $specs[] = ['a' => $newcomer, 'b' => $moderator, 'forced' => ['boasvindas'], 'hot' => false];
        $specs[] = ['a' => $newcomer, 'b' => $influencer, 'forced' => ['fan'], 'hot' => false];

        // Quem se bloqueou já conversou antes do bloqueio (uma conversa curta, que termina antes dele).
        foreach ($blocks as $pair => $blockedAt) {
            [$a, $b] = explode('|', $pair);
            if (isset($personas[$a], $personas[$b]) && $personas[$a]['status'] === 'active' && $personas[$b]['status'] === 'active') {
                $specs[] = ['a' => $a, 'b' => $b, 'cutoff' => $blockedAt, 'target' => 8, 'hot' => false];
            }
        }

        return $specs;
    }

    /** @return list<array<string, mixed>> */
    private function planOwnerConversations(ShowcaseContext $ctx): array
    {
        $rng = $ctx->rng();
        $owner = $ctx->owner();

        $friends = array_values(array_filter(
            $ctx->personas(),
            fn (array $p) => $p['status'] === 'active' && array_intersect(['new_account', 'influencer', 'moderator'], $p['traits']) === [],
        ));
        $friends = $rng->shuffle($friends);

        // Quem já tem vínculo de seguidor com o dono vem primeiro (conversa mais natural).
        if ($owner) {
            $linked = DB::table('followers')
                ->where('follower_id', $owner->id)->pluck('following_id')
                ->merge(DB::table('followers')->where('following_id', $owner->id)->pluck('follower_id'))
                ->all();
            usort($friends, fn (array $x, array $y) => (int) in_array($ctx->user($y['slug'])->id, $linked, true) <=> (int) in_array($ctx->user($x['slug'])->id, $linked, true));
        }

        $moderator = Personas::withTrait('moderator')[0];
        $influencers = Personas::withTrait('influencer');

        $specs = [
            ['a' => $moderator, 'owner' => true, 'forced' => ['owner_moderadora', 'owner_feedback'], 'hot' => true, 'unread' => true],
            ['a' => $influencers[0], 'owner' => true, 'forced' => ['owner_colab'], 'hot' => true, 'unread' => true],
            ['a' => $influencers[1], 'owner' => true, 'forced' => ['owner_dica'], 'hot' => false, 'unread' => false],
        ];
        $friendKinds = [
            [['owner_tenis'], ['hot' => true, 'unread' => true]],
            [['owner_treino', 'owner_amigos'], []],
            [['owner_pr'], ['mute' => true]],
            [['owner_prova', 'owner_amigos'], ['archive' => true]],
            [['owner_amigos', 'owner_treino'], []],
        ];
        foreach ($friendKinds as $i => [$kinds, $extra]) {
            $specs[] = $extra + ['a' => $friends[$i]['slug'], 'owner' => true, 'forced' => $kinds, 'hot' => false, 'unread' => false];
        }

        return $specs;
    }

    /**
     * Bloqueios entre contas demo: "slugA|slugB" (ordem alfabética) => data do bloqueio.
     *
     * @return array<string, CarbonImmutable>
     */
    private function blocks(ShowcaseContext $ctx): array
    {
        $slugs = [];
        foreach ($ctx->users() as $slug => $user) {
            $slugs[$user->id] = $slug;
        }
        if ($slugs === []) {
            return [];
        }

        $blocks = [];
        $rows = DB::table('blocked_users')->whereIn('user_id', array_keys($slugs))->whereIn('blocked_user_id', array_keys($slugs))->orderBy('id')->get();
        foreach ($rows as $row) {
            $blocks[$this->pairKey($slugs[$row->user_id], $slugs[$row->blocked_user_id])] = CarbonImmutable::parse($row->created_at);
        }

        return $blocks;
    }

    private function pairKey(string $a, string $b): string
    {
        return strcmp($a, $b) <= 0 ? $a.'|'.$b : $b.'|'.$a;
    }

    // -- Uma conversa ---------------------------------------------------------------------------------------------

    /** @param  array<string, mixed>  $spec */
    private function conversation(ShowcaseContext $ctx, array $spec): void
    {
        $rng = $ctx->rng();
        $now = $ctx->now();
        $isOwner = (bool) ($spec['owner'] ?? false);
        $slugX = $spec['a'];
        $slugY = $isOwner ? null : $spec['b'];

        $pa = $ctx->persona($slugX);
        $pb = $isOwner ? ['name' => '', 'gender' => 'male', 'city' => '', 'traits' => [], 'level' => 'intermediário', 'sport' => 'corrida de rua', 'pace' => 5.5] : $ctx->persona($slugY);

        $userX = $ctx->user($slugX);
        $userY = $isOwner ? $ctx->owner() : $ctx->user($slugY);

        $images = $rng->chance($isOwner ? 0.2 : 0.17);
        $docs = $rng->chance(0.3);
        $target = $spec['target'] ?? (int) $rng->weighted([8 => 44, 15 => 32, 28 => 18, 50 => 6]);
        $hot = (bool) ($spec['hot'] ?? false);
        $cutoff = $spec['cutoff'] ?? null;

        // Episódios (cada um: lista de falas já orientadas para x/y).
        $episodes = [];
        $total = 0;
        if (isset($spec['forced'])) {
            foreach ($spec['forced'] as $kind) {
                $episodes[] = $this->episode($kind, $pa, $pb, $isOwner, $images, $docs, $rng);
            }
        } else {
            $pool = ChatScripts::kinds($pa, $pb, $images);
            while ($total < $target && $pool !== []) {
                $kind = (string) $rng->weighted($pool);
                unset($pool[$kind]);
                $episode = $this->episode($kind, $pa, $pb, false, $images, $docs, $rng);
                if ($episodes !== [] && $total + count($episode) > self::MAX_MESSAGES) {
                    continue;
                }
                $episodes[] = $episode;
                $total += count($episode);
                if ($cutoff) {
                    break;
                }
            }

            // Conversa com fotos tem ao menos uma: se nenhum assunto sorteado trouxe foto, entra um de fotos.
            $hasImage = array_filter($episodes, fn (array $episode) => array_filter($episode, fn (array $turn) => isset($turn['img'])) !== []) !== [];
            if ($images && ! $hasImage && ! $cutoff) {
                $extra = $this->episode('foto', $pa, $pb, false, true, $docs, $rng);
                if ($total + count($extra) <= self::MAX_MESSAGES) {
                    $episodes[] = $extra;
                }
            }
        }

        // Datas de início de cada episódio.
        $createdX = CarbonImmutable::instance($userX->created_at);
        $createdY = $userY ? CarbonImmutable::instance($userY->created_at) : $now->subDays(200);
        $minStart = max($createdX, $createdY)->addHour();
        $cap = $now->subMinutes(3);
        if ($cutoff) {
            $cap = $cap->min($cutoff->subHour());
        }

        $starts = [];
        foreach ($episodes as $i => $_) {
            $last = $i === count($episodes) - 1;
            $starts[] = match (true) {
                $hot && $last => $now->subMinutes($rng->int(150, 900)),
                $cutoff !== null => $ctx->moment($this->daysUntil($now, $cutoff) + 60, $this->daysUntil($now, $cutoff) + 2, self::CHAT_HOURS),
                $rng->chance(0.55) => $ctx->moment(21, $hot ? 3 : 1, self::CHAT_HOURS),
                default => $ctx->moment(150, $hot ? 3 : 14, self::CHAT_HOURS),
            };
        }
        usort($starts, fn (CarbonImmutable $x, CarbonImmutable $y) => $x <=> $y);

        // Linha do tempo de todas as falas.
        $messages = [];
        $previousEnd = null;
        foreach ($episodes as $i => $episode) {
            $start = $starts[$i];
            $shift = $rng->int(30, 480);
            if ($start < $minStart) {
                $start = $minStart->addMinutes($shift);
            }
            $gap = $rng->int(0, 600);
            if ($previousEnd && $start < $previousEnd->addHours(5)) {
                $start = $previousEnd->addHours(5)->addMinutes($gap);
            }
            if ($start > $cap->subMinutes(90) && $i > 0) {
                break;
            }

            // Conversa de hoje: o que seria "no dia seguinte" é cortado (não cabe), e o resto roda mais depressa.
            $compress = $start > $now->subHours(30);
            if ($compress) {
                foreach ($episode as $j => $turn) {
                    if ($j >= 6 && ($turn['g'] ?? null) === 'x') {
                        $episode = array_slice($episode, 0, $j);
                        break;
                    }
                }
            }
            $times = $this->timeline($episode, $start, $compress, $rng);
            foreach ($episode as $j => $turn) {
                $messages[] = $turn + ['at' => $times[$j]];
            }
            $previousEnd = end($times);
        }

        // Nunca no futuro nem depois do corte (bloqueio): comprime o fim mantendo a ordem.
        $limit = $cap;
        for ($i = count($messages) - 1; $i >= 0; $i--) {
            $back = $rng->int(25, 180);
            if ($messages[$i]['at'] > $limit) {
                $messages[$i]['at'] = $limit;
            }
            $limit = $messages[$i]['at']->subSeconds($back);
        }

        $this->decideReading($messages, $spec, $now, $rng);

        // Arquivada / silenciada (por quem): só conversas antigas e já lidas, mais as marcadas para o dono.
        $archiveRoll = $rng->chance(0.12);
        $muteRoll = $rng->chance(0.08);
        $archiveSide = $rng->chance(0.5) ? 'x' : 'y';
        $muteSide = $rng->chance(0.5) ? 'x' : 'y';
        $allRead = end($messages)['read_at'] !== null;
        if ($isOwner) {
            $archiver = ! empty($spec['archive']) ? 'y' : null;
            $muter = ! empty($spec['mute']) ? 'y' : null;
        } else {
            $archiver = $archiveRoll && $allRead && end($messages)['at'] < $now->subDays(30) ? $archiveSide : null;
            $muter = $muteRoll && $allRead ? $muteSide : null;
        }

        if (! $userY) {
            return;
        }

        $this->persist($ctx, $userX->id, $userY->id, $slugX, $slugY ?? 'owner', $messages, $archiver, $muter);
    }

    /**
     * @return list<array<string, mixed>> falas com `side` (x/y), `t`, `g`, `img`, `doc`
     */
    private function episode(string $kind, array $pa, array $pb, bool $owner, bool $images, bool $docs, ShowcaseRng $rng): array
    {
        $aFirst = $owner || ChatScripts::initiatorIsFirst($kind, $pa, $pb, $rng);
        $context = $aFirst ? ChatScripts::context($pa, $pb) : ChatScripts::context($pb, $pa);

        $turns = [];
        foreach (ChatScripts::episode($kind, $context, $rng) as $turn) {
            $dep = $turn['dep'] ?? null;
            if (($dep === 'img' && ! $images) || ($dep === 'doc' && ! $docs)) {
                continue;
            }
            $turn['side'] = (($turn['w'] === 'a') === $aFirst) ? 'x' : 'y';
            $turns[] = $turn;
        }

        return $turns;
    }

    private function daysUntil(CarbonImmutable $now, CarbonImmutable $moment): int
    {
        return max(1, (int) floor($moment->diffInDays($now, true)));
    }

    /**
     * Horário de cada fala: respostas em minutos ou horas, nada de madrugada.
     *
     * @param  list<array<string, mixed>>  $episode
     * @return list<CarbonImmutable>
     */
    private function timeline(array $episode, CarbonImmutable $start, bool $compress, ShowcaseRng $rng): array
    {
        $times = [];
        $cursor = $start;
        $previous = null;

        foreach ($episode as $i => $turn) {
            $pick = $rng->int(0, 99);
            $fraction = $rng->int(0, 10000) / 10000;
            $morning = $rng->int(0, 10800);

            if ($i > 0) {
                $code = $turn['g'] ?? ($turn['side'] === $previous ? 'b' : ($pick < 50 ? 'f' : ($pick < 85 ? 'n' : 's')));
                if ($compress && in_array($code, ['s', 'd', 'x'], true)) {
                    $code = 'n';
                }
                [$low, $high] = self::GAPS[$code];
                $cursor = $cursor->addSeconds((int) round($low + ($high - $low) * $fraction));
            }
            if ($cursor->hour < 6) {
                $cursor = $cursor->setTime(6, 0)->addSeconds($morning);
            }

            $times[] = $cursor;
            $previous = $turn['side'];
        }

        return $times;
    }

    /**
     * Define `read_at`: respondeu = leu; o fim recente da conversa pode ficar não lido (até 3 mensagens seguidas).
     *
     * @param  list<array<string, mixed>>  $messages
     */
    private function decideReading(array &$messages, array $spec, CarbonImmutable $now, ShowcaseRng $rng): void
    {
        $count = count($messages);
        $lastSide = $messages[$count - 1]['side'];

        $block = 0;
        for ($i = $count - 1; $i >= 0 && $messages[$i]['side'] === $lastSide; $i--) {
            $block++;
        }

        $unreadChance = $rng->chance(0.5);
        $unreadCount = $rng->int(1, 3);
        $recent = $messages[$count - 1]['at'] > $now->subDays(3);
        // Com o dono, o não lido é sempre da persona (lado x) que escreveu por último.
        $unread = ! empty($spec['owner'])
            ? ! empty($spec['unread']) && $lastSide === 'x'
            : $recent && $unreadChance && empty($spec['cutoff']);
        $unreadFrom = $unread ? $count - min($block, $unreadCount) : $count;

        foreach ($messages as $i => $message) {
            $readDelay = $rng->int(20, 420);
            if ($i >= $unreadFrom) {
                $messages[$i]['read_at'] = null;

                continue;
            }

            $reply = null;
            for ($j = $i + 1; $j < $count; $j++) {
                if ($messages[$j]['side'] !== $message['side']) {
                    $reply = $messages[$j]['at'];
                    break;
                }
            }

            $readAt = $message['at']->addSeconds($readDelay);
            if ($reply && $readAt > $reply->subSeconds(3)) {
                $readAt = $reply->subSeconds(3);
            }
            $messages[$i]['read_at'] = max($message['at'], $readAt->min($now));
        }
    }

    // -- Gravação ---------------------------------------------------------------------------------------------------

    /** @param  list<array<string, mixed>>  $messages */
    private function persist(ShowcaseContext $ctx, int $idX, int $idY, string $slugX, string $slugY, array $messages, ?string $archiver, ?string $muter): void
    {
        // Idempotência por conversa (as datas dependem de "agora", então não servem de chave): se o par já tem mensagens
        // do showcase, a conversa já foi criada em uma rodada anterior.
        $ids = DB::table('messages')
            ->where(fn ($q) => $q->where('sender_id', $idX)->where('receiver_id', $idY))
            ->orWhere(fn ($q) => $q->where('sender_id', $idY)->where('receiver_id', $idX))
            ->pluck('id');
        foreach ($ids as $id) {
            if ($ctx->isTracked('messages', $id)) {
                return;
            }
        }

        DB::transaction(fn () => $this->insertConversation($ctx, $idX, $idY, $slugX, $slugY, $messages, $archiver, $muter));
    }

    /** @param  list<array<string, mixed>>  $messages */
    private function insertConversation(ShowcaseContext $ctx, int $idX, int $idY, string $slugX, string $slugY, array $messages, ?string $archiver, ?string $muter): void
    {
        $archiverId = $archiver === null ? null : ($archiver === 'x' ? $idX : $idY);
        $counter = 0;

        foreach ($messages as $message) {
            $sender = $message['side'] === 'x' ? $idX : $idY;
            $receiver = $message['side'] === 'x' ? $idY : $idX;
            $counter++;
            $seed = "chat-{$slugX}-{$slugY}-{$counter}";

            $type = 'text';
            $filePath = null;
            if (isset($message['img'])) {
                $type = 'image';
                $filePath = $ctx->images()->pick($message['img'], $seed, 'chat')['storage'];
            } elseif (isset($message['doc'])) {
                $type = 'document';
                $filePath = $this->document($ctx, $seed, $message['doc']);
            }

            $ctx->insertTracked('messages', [
                'sender_id' => $sender,
                'receiver_id' => $receiver,
                'content' => $type === 'document' ? $message['doc']['name'] : $message['t'],
                'type' => $type,
                'file_path' => $filePath,
                'read_at' => $message['read_at'],
                'archived_by_sender' => $archiverId === $sender,
                'archived_by_receiver' => $archiverId === $receiver,
                'created_at' => $message['at'],
                'updated_at' => $message['at'],
            ]);
        }

        $at = end($messages)['at'];
        foreach (['x' => [$idX, $idY], 'y' => [$idY, $idX]] as $side => [$user, $peer]) {
            $archived = $archiver === $side;
            $muted = $muter === $side;
            if (! $archived && ! $muted) {
                continue;
            }
            if (DB::table('chat_preferences')->where('user_id', $user)->where('peer_id', $peer)->exists()) {
                continue;
            }

            $ctx->insertTracked('chat_preferences', [
                'user_id' => $user,
                'peer_id' => $peer,
                'is_muted' => $muted,
                'is_archived' => $archived,
                'created_at' => $at,
                'updated_at' => $at,
            ]);
        }
    }

    /**
     * Grava o PDF fictício (disco `public`, pasta de documentos do chat) e devolve o `file_path` no formato do controller.
     *
     * @param  array{name: string, title: string, lines: list<string>}  $document
     */
    private function document(ShowcaseContext $ctx, string $seed, array $document): string
    {
        $path = 'messages/documents/'.substr(sha1($seed.'|'.$document['name']), 0, 40).'.pdf';

        $disk = Storage::disk('public');
        if (! $disk->exists($path)) {
            $disk->put($path, ChatPdf::make($document['title'], $document['lines']));
        }
        $ctx->trackFile($path);

        return 'storage/'.$path;
    }
}
