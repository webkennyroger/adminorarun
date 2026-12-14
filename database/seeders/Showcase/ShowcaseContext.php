<?php

namespace Database\Seeders\Showcase;

use App\Actions\Users\DeleteUserAccount;
use App\Models\Activity;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Carbon\CarbonImmutable;
use Faker\Factory as FakerFactory;
use Faker\Generator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

/**
 * Estado compartilhado do seeder de demonstração: gerador determinístico, relógio, usuários/personas, imagens e o
 * registro (`showcase_records`) de tudo o que foi criado, que o `showcase:purge` usa para desfazer.
 */
final class ShowcaseContext
{
    public const SEED = 20261215;

    /** Domínio reservado (RFC 2606): os e-mails demo nunca entregam. */
    public const EMAIL_DOMAIN = 'demo.example.com';

    /** `table_name` usado no registro para arquivos do disco `public` (o caminho fica em `record_id`). */
    public const FILES = '@files';

    private const TABLE = 'showcase_records';

    /** Tabelas cujos registros precisam do `delete()` do model (os hooks apagam curtidas, respostas e votos). */
    private const MODEL_DELETERS = [
        'posts' => Post::class,
        'activities' => Activity::class,
        'comments' => Comment::class,
    ];

    /** Pastas do disco `public` de onde o purge pode apagar arquivos. */
    private const FILE_DIRECTORIES = ['activities_media/', 'comments/media/', 'messages/', 'stories/', 'profile-photos/', 'profiles/', 'covers/', 'challenges/', 'clubs/', 'events/'];

    private ShowcaseRng $rng;

    private ?Generator $faker = null;

    private ShowcaseImages $images;

    private CarbonImmutable $now;

    private string $module = 'showcase';

    /** @var Collection<string, User>|null */
    private ?Collection $users = null;

    public function __construct(?CarbonImmutable $now = null, private int $seed = self::SEED, ?ShowcaseImages $images = null)
    {
        $this->now = ($now ?? CarbonImmutable::now())->setSecond(0)->setMicrosecond(0);
        $this->rng = new ShowcaseRng($seed);
        $this->images = $images ?? new ShowcaseImages(fn (string $path) => $this->trackFile($path));
    }

    // -- Módulo atual, aleatoriedade e relógio ---------------------------------------------------------------------

    /**
     * Marca o início de um módulo: o gerador (e o Faker) são re-semeados a partir do nome do módulo, então o
     * resultado de um módulo não depende de quais outros rodaram antes (`--only`), e os registros passam a ser dele.
     */
    public function beginModule(string $name): void
    {
        $this->module = $name;
        $this->rng->reseed($this->seed ^ crc32($name));
        $this->faker?->seed($this->seed ^ crc32($name));
        $this->images->beginModule($name);
    }

    public function module(): string
    {
        return $this->module;
    }

    public function seed(): int
    {
        return $this->seed;
    }

    public function rng(): ShowcaseRng
    {
        return $this->rng;
    }

    /**
     * Faker pt_BR com semente fixa. Atenção: `fakerphp/faker` é dependência de desenvolvimento e não existe na
     * imagem de produção (`composer install --no-dev`); módulos que precisam rodar lá devem usar só `rng()`.
     */
    public function faker(): Generator
    {
        if (! class_exists(FakerFactory::class)) {
            throw new RuntimeException('fakerphp/faker não está instalado (dependência de desenvolvimento): use $ctx->rng() e textos próprios.');
        }

        if ($this->faker === null) {
            $this->faker = FakerFactory::create('pt_BR');
            $this->faker->seed($this->seed ^ crc32($this->module));
        }

        return $this->faker;
    }

    /** "Hoje": o relógio base, fixo durante a execução (minuto cheio). */
    public function now(): CarbonImmutable
    {
        return $this->now;
    }

    /**
     * Daqui a `$days` dias para trás. Sem `$hour`, mantém o horário de `now()`; com `$hour` (e `$minute`) fixa o
     * horário do dia. Nunca devolve um instante no futuro.
     */
    public function daysAgo(int $days, ?int $hour = null, ?int $minute = null): CarbonImmutable
    {
        $moment = $this->now->subDays(max(0, $days));
        if ($hour !== null) {
            $moment = $moment->setTime($hour, $minute ?? 0);
        }

        return $moment->greaterThan($this->now) ? $this->now : $moment;
    }

    /**
     * Um instante plausível entre `$fromDaysAgo` e `$toDaysAgo` dias atrás (`from >= to`). O horário segue os pesos
     * por hora (`hora => peso`); por padrão, concentra em manhã cedo, almoço e fim de tarde/noite, como corredores.
     *
     * @param  array<int, int|float>|null  $hourWeights
     */
    public function moment(int $fromDaysAgo, int $toDaysAgo = 0, ?array $hourWeights = null): CarbonImmutable
    {
        $hourWeights ??= [5 => 5, 6 => 14, 7 => 12, 8 => 6, 9 => 3, 10 => 2, 11 => 2, 12 => 4, 13 => 3, 14 => 1, 15 => 1, 16 => 2, 17 => 6, 18 => 14, 19 => 12, 20 => 6, 21 => 3, 22 => 1];

        $days = $this->rng->int(min($fromDaysAgo, $toDaysAgo), max($fromDaysAgo, $toDaysAgo));
        $hour = (int) $this->rng->weighted($hourWeights);

        $moment = $this->now->subDays($days)->setTime($hour, $this->rng->int(0, 59), $this->rng->int(0, 59));

        return $moment->greaterThan($this->now) ? $this->now : $moment;
    }

    // -- Pessoas ---------------------------------------------------------------------------------------------------

    /** @return array<string, array<string, mixed>> personas indexadas pelo slug */
    public function personas(): array
    {
        return Personas::bySlug();
    }

    /** @return array<string, mixed> */
    public function persona(string $slug): array
    {
        return Personas::bySlug()[$slug] ?? throw new InvalidArgumentException("Persona desconhecida: {$slug}.");
    }

    public function email(string $slug): string
    {
        return $slug.'@'.self::EMAIL_DOMAIN;
    }

    /**
     * Usuários demo já criados (do registro, então vale também com `--only`), indexados pelo slug da persona, com
     * o profile carregado.
     *
     * @return Collection<string, User>
     */
    public function users(): Collection
    {
        if ($this->users === null) {
            $ids = $this->tracked('users');
            $this->users = User::with('profile')
                ->whereIn('id', $ids)
                ->orderBy('id')
                ->get()
                ->keyBy(fn (User $user) => Str::before($user->email, '@'));
        }

        return $this->users;
    }

    public function user(string $slug): User
    {
        return $this->users()->get($slug) ?? throw new InvalidArgumentException("Usuário demo não encontrado: {$slug} (o módulo users rodou?).");
    }

    /** O super-admin (config `app.super_admin_email`), somente leitura: nunca altere, apague nem registre-o. */
    public function owner(): ?User
    {
        $email = strtolower(trim((string) config('app.super_admin_email')));

        return $email === '' ? null : User::whereRaw('lower(email) = ?', [$email])->first();
    }

    /**
     * Senha em texto puro de um usuário demo: aleatória e imprevisível (nunca impressa nem registrada), ou a de
     * `SHOWCASE_PASSWORD` (só uso local; ignorada em produção).
     */
    public function password(): string
    {
        $fixed = (string) env('SHOWCASE_PASSWORD', '');
        if ($fixed !== '' && ! app()->isProduction()) {
            return $fixed;
        }

        return Str::random(40);
    }

    public function usesFixedPassword(): bool
    {
        return (string) env('SHOWCASE_PASSWORD', '') !== '' && ! app()->isProduction();
    }

    public function images(): ShowcaseImages
    {
        return $this->images;
    }

    // -- Registro (showcase_records) -------------------------------------------------------------------------------

    /**
     * Registra um registro criado pelo showcase. Aceita o model criado ou (tabela, id). O dono (super-admin) nunca
     * pode ser registrado. Idempotente: registrar de novo não duplica.
     *
     * @param  array<string, mixed>  $extra  dados livres (JSON) para o módulo usar no purge
     */
    public function track(Model|string $table, int|string|null $id = null, array $extra = []): void
    {
        if ($table instanceof Model) {
            if ($table instanceof User && User::isSuperAdminEmail($table->email)) {
                throw new RuntimeException('O super-admin nunca pode ser registrado no showcase.');
            }
            $id = $table->getKey();
            $table = $table->getTable();
        }

        if ($id === null || $id === '') {
            throw new InvalidArgumentException('track() precisa do id do registro.');
        }

        DB::table(self::TABLE)->insertOrIgnore([
            'module' => $this->module,
            'table_name' => $table,
            'record_id' => (string) $id,
            'extra' => $extra === [] ? null : json_encode($extra, JSON_UNESCAPED_UNICODE),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($table === 'users') {
            $this->users = null;
        }
    }

    /**
     * Insere uma linha na tabela (query builder, sem hooks nem eventos) e a registra. Para tabelas pivô com `id`
     * (followers, blocked_users, likes, ...). Devolve o id inserido.
     *
     * @param  array<string, mixed>  $row
     */
    public function insertTracked(string $table, array $row): int
    {
        $id = (int) DB::table($table)->insertGetId($row);
        $this->track($table, $id);

        return $id;
    }

    /** Registra um arquivo gravado no disco `public` (caminho relativo ao disco, o mesmo guardado no banco). */
    public function trackFile(string $path): void
    {
        $path = ltrim($path, '/');
        if ($path === '' || str_contains($path, '..')) {
            throw new InvalidArgumentException("Caminho de arquivo inválido: {$path}");
        }

        $this->track(self::FILES, $path);
    }

    public function isTracked(string $table, int|string $id): bool
    {
        return DB::table(self::TABLE)->where('table_name', $table)->where('record_id', (string) $id)->exists();
    }

    /**
     * Ids (como string) registrados em uma tabela; `$module` restringe a um módulo.
     *
     * @return list<string>
     */
    public function tracked(string $table, ?string $module = null): array
    {
        return DB::table(self::TABLE)
            ->where('table_name', $table)
            ->when($module !== null, fn ($query) => $query->where('module', $module))
            ->orderBy('id')
            ->pluck('record_id')
            ->map(fn ($id) => (string) $id)
            ->all();
    }

    /** Remove registros do registro (não do banco). */
    public function untrack(string $table, int|string $id): void
    {
        DB::table(self::TABLE)->where('table_name', $table)->where('record_id', (string) $id)->delete();
    }

    /**
     * Quantidade de registros por tabela (`@files` para arquivos).
     *
     * @return array<string, int>
     */
    public function trackedCounts(?string $module = null): array
    {
        return DB::table(self::TABLE)
            ->when($module !== null, fn ($query) => $query->where('module', $module))
            ->selectRaw('table_name, count(*) as total')
            ->groupBy('table_name')
            ->orderBy('table_name')
            ->pluck('total', 'table_name')
            ->map(fn ($total) => (int) $total)
            ->all();
    }

    /** @return list<string> nomes de módulos que têm registros */
    public function trackedModules(): array
    {
        return DB::table(self::TABLE)->distinct()->orderBy('module')->pluck('module')->all();
    }

    /**
     * Apaga do banco e do disco tudo o que `$module` registrou (ou de todos os módulos, com null), do mais novo
     * para o mais antigo, e tira os itens do registro. Usuários demo vão por DeleteUserAccount; o super-admin é
     * sempre ignorado. Devolve o que foi removido por tabela.
     *
     * @return array<string, int>
     */
    public function purgeTracked(?string $module = null): array
    {
        $removed = [];
        $run = [];
        $runTable = null;

        $flush = function () use (&$run, &$runTable, &$removed) {
            if ($run !== []) {
                $removed[$runTable] = ($removed[$runTable] ?? 0) + $this->deleteRecords($runTable, array_column($run, 'record_id'));
                DB::table(self::TABLE)->whereIn('id', array_column($run, 'id'))->delete();
            }
            $run = [];
        };

        $rows = DB::table(self::TABLE)
            ->when($module !== null, fn ($query) => $query->where('module', $module))
            ->orderByDesc('id')
            ->get(['id', 'table_name', 'record_id']);

        foreach ($rows as $row) {
            if ($row->table_name !== $runTable || count($run) >= 200) {
                $flush();
                $runTable = $row->table_name;
            }
            $run[] = ['id' => $row->id, 'record_id' => $row->record_id];
        }
        $flush();

        $this->users = null;

        return $removed;
    }

    /** @param  list<string>  $ids */
    private function deleteRecords(string $table, array $ids): int
    {
        if ($table === self::FILES) {
            return $this->deleteFiles($ids);
        }

        if ($table === 'users') {
            return $this->deleteUsers($ids);
        }

        if (! Schema::hasTable($table)) {
            return 0;
        }

        if (isset(self::MODEL_DELETERS[$table])) {
            $model = self::MODEL_DELETERS[$table];
            $count = 0;
            $model::whereIn('id', $ids)->get()->each(function (Model $record) use (&$count) {
                $record->delete();
                $count++;
            });

            return $count;
        }

        return DB::table($table)->whereIn('id', $ids)->delete();
    }

    /** @param  list<string>  $paths */
    private function deleteFiles(array $paths): int
    {
        $disk = Storage::disk('public');
        $count = 0;
        foreach ($paths as $path) {
            if (str_contains($path, '..') || ! Str::startsWith($path, self::FILE_DIRECTORIES)) {
                continue;
            }
            if ($disk->exists($path)) {
                $disk->delete($path);
                $count++;
            }
        }

        return $count;
    }

    /**
     * Exclui as contas demo pela Action do app (que também apaga os arquivos delas). As assinaturas fictícias
     * (ids `sub_showcase_*`) saem antes, para a Action nunca tentar cancelá-las no Stripe.
     *
     * @param  list<string>  $ids
     */
    private function deleteUsers(array $ids): int
    {
        $count = 0;
        foreach (User::whereIn('id', $ids)->get() as $user) {
            if (User::isSuperAdminEmail($user->email) || ! Str::endsWith(strtolower($user->email), '@'.self::EMAIL_DOMAIN)) {
                continue;
            }

            $subscriptions = DB::table('subscriptions')->where('user_id', $user->id)->pluck('id');
            DB::table('subscription_items')->whereIn('subscription_id', $subscriptions)->delete();
            DB::table('subscriptions')->whereIn('id', $subscriptions)->delete();

            app(DeleteUserAccount::class)->execute($user);
            $count++;
        }

        return $count;
    }
}
