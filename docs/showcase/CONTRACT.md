# Showcase: contrato para os módulos

Seeder de demonstração do Ora Run: popula o backend com dados fictícios muito realistas (usuários brasileiros com foto,
atividades com rota, feed, clubes, desafios, chat...) para ver o app "como se fosse real". Cada módulo é uma classe em
`database/seeders/Showcase/Modules/<Nome>Module.php`, descoberta automaticamente (nada de lista central).

```
php artisan showcase:seed [--only=users,activities] [--i-know-this-is-production]
php artisan showcase:purge [--dry-run] [--i-know-this-is-production]
```

Em produção os dois comandos exigem `--i-know-this-is-production` (o `--dry-run` do purge dispensa). Os seeders
antigos (`UserSeeder`, `DemoUsageSeeder`) continuam se recusando a rodar em produção; o showcase é a exceção pedida
pelo dono.

## Arquivos

| Arquivo | Papel |
| --- | --- |
| `app/Console/Commands/ShowcaseSeed.php`, `ShowcasePurge.php` | Comandos |
| `database/seeders/Showcase/ShowcaseModule.php` | Classe base dos módulos |
| `database/seeders/Showcase/ShowcaseModules.php` | Descoberta e ordenação por `dependsOn()` |
| `database/seeders/Showcase/ShowcaseContext.php` | Estado compartilhado, registro de tudo o que foi criado |
| `database/seeders/Showcase/ShowcaseRng.php` | Gerador determinístico |
| `database/seeders/Showcase/ShowcaseImages.php` | Fotos (manifesto `images.json`, download, GD, fallback) |
| `database/seeders/Showcase/Personas.php` | Elenco de 36 pessoas fictícias |
| `database/seeders/Showcase/Modules/UsersModule.php` | Primeiro módulo (usuários, perfis, seguidores, bloqueios) |
| `database/migrations/2026_12_15_000000_create_showcase_records_table.php` | Tabela `showcase_records` |

## Como escrever um módulo

Crie só o seu arquivo, sem editar mais nada. O `name()` é minúsculo e único; `dependsOn()` lista nomes de outros módulos.

```php
<?php

namespace Database\Seeders\Showcase\Modules;

use App\Models\Post;
use Database\Seeders\Showcase\ShowcaseContext;
use Database\Seeders\Showcase\ShowcaseModule;

class FeedModule extends ShowcaseModule
{
    public function name(): string
    {
        return 'feed';
    }

    public function dependsOn(): array
    {
        return ['users', 'activities'];
    }

    public function run(ShowcaseContext $ctx): void
    {
        $rng = $ctx->rng();

        foreach ($ctx->users() as $slug => $user) {          // usuários demo, indexados pelo slug da persona
            $persona = $ctx->persona($slug);
            if ($user->isSuspended() || ! $rng->chance(0.7)) { // sorteie SEMPRE antes de checar se já existe (determinismo)
                continue;
            }

            $when = $ctx->moment(120, 1);                      // instante plausível (nunca no futuro)
            $photo = $ctx->images()->pick('run_group', $slug.'-post-1', 'posts');

            $post = Post::firstOrCreate(
                ['user_id' => $user->id, 'created_at' => $when],   // chave natural estável => idempotente
                ['type' => 'post', 'content' => 'Longão de domingo com o pessoal...', 'media' => [$photo['url']]],
            );
            $ctx->track($post);                                 // OBRIGATÓRIO: é o que o purge usa
        }
    }

    // purge() é opcional: o padrão apaga tudo o que este módulo registrou, do mais novo para o mais antigo.
}
```

Regras:

- **Idempotente**: rodar duas vezes não duplica. Use `firstOrCreate`/`updateOrCreate` por chave natural estável (e-mail,
  nome, par de ids) ou confira existência antes de inserir.
- **Determinístico**: só use `$ctx->rng()` (e `$ctx->faker()` só quando não precisar rodar em produção, veja abaixo).
  Nunca `rand()`, `mt_rand()`, `fake()`, `now()` solto ou `Str::random()` para dados de conteúdo. O gerador é
  re-semeado por módulo (`seed ^ crc32(name)`), então o seu resultado não depende de quais módulos rodaram antes.
  Faça todos os sorteios mesmo quando o registro já existe, na mesma ordem, para a sequência não variar entre execuções.
- **Rastreado**: tudo o que você cria precisa de `track()`/`insertTracked()`/`trackFile()`, inclusive curtidas, seguidores
  e mensagens do dono (esses o purge precisa remover; os que já existiam antes, não). Só use `track()` em registros que
  o showcase criou nesta rodada ou em rodadas anteriores; nunca em dados pré-existentes.
- **Sem efeitos colaterais externos**: nada de Stripe, e-mail, push, notificações reais, broadcast (Reverb) nem
  `event()` que dispare listeners de envio. Use `Model::withoutEvents()`/`DB::table()` quando o model dispararia algo.
  Se o model tem hooks úteis (como `Post`, que apaga curtidas ao ser excluído), o purge já os usa para `posts`,
  `activities` e `comments`.
- **Não toque no dono** (super-admin): `$ctx->owner()` é só leitura (perfil, senha e papel intocáveis; `track()` recusa
  registrá-lo). Você pode criar linhas que o ligam ao conteúdo demo (curtida, comentário, mensagem, seguidor), sempre
  rastreadas.
- **Realismo**: datas espalhadas (últimos ~6 meses, mais densas nas últimas semanas), horários plausíveis (corrida cedo
  de manhã e no fim da tarde, não às 3h), textos em pt-BR natural e específico da pessoa (use `Personas`: cidade, meta,
  nível, ritmo). Nada de lorem ipsum, "Teste 1", "Post de exemplo", frases genéricas repetidas. Varie tamanho, use gírias
  leves e emojis com moderação. Números coerentes (ritmo e distância compatíveis com o nível da persona; um iniciante
  não corre 10 km a 4:00/km). Respeite `status` da persona: conta banida/suspensa e `new_account` (sem atividades).
- **Respeite as regras do app**: bloqueios (`blocked_users`), privacidade (`privacy`: `public`/`followers`/`private`;
  cada persona tem a sua padrão), contas ocultas (`User::BLOCKED_STATUSES`, `ContentAccess`, `scopeVisible`). Quem
  bloqueou não interage com o bloqueado.
- **Dados visíveis nas telas**: confira as telas do app e do painel (Livewire) que mostram o dado; preencha as colunas
  que elas leem (contadores como `members_count` devem bater com as linhas reais).

## ShowcaseContext (`$ctx`)

```php
final class ShowcaseContext
{
    public const SEED = 20261215;
    public const EMAIL_DOMAIN = 'demo.example.com';
    public const FILES = '@files';

    public function __construct(?CarbonImmutable $now = null, int $seed = self::SEED, ?ShowcaseImages $images = null);
    public function beginModule(string $name): void;          // chamado pelo comando
    public function module(): string;                         // módulo atual
    public function seed(): int;

    // Aleatoriedade e tempo
    public function rng(): ShowcaseRng;
    public function faker(): \Faker\Generator;                // pt_BR, com semente; só em dev (veja abaixo)
    public function now(): CarbonImmutable;                   // "hoje" (fixo na execução)
    public function daysAgo(int $days, ?int $hour = null, ?int $minute = null): CarbonImmutable;
    public function moment(int $fromDaysAgo, int $toDaysAgo = 0, ?array $hourWeights = null): CarbonImmutable;

    // Pessoas
    public function personas(): array;                        // slug => persona
    public function persona(string $slug): array;
    public function email(string $slug): string;              // <slug>@demo.example.com
    public function users(): Collection;                      // slug => User (com profile), vindos do registro
    public function user(string $slug): User;
    public function owner(): ?User;                           // super-admin, SOMENTE LEITURA
    public function password(): string;                       // aleatória (40 chars) ou SHOWCASE_PASSWORD local
    public function usesFixedPassword(): bool;
    public function images(): ShowcaseImages;

    // Registro (showcase_records)
    public function track(Model|string $table, int|string|null $id = null, array $extra = []): void;
    public function insertTracked(string $table, array $row): int;   // DB::table()->insertGetId + track
    public function trackFile(string $path): void;                   // relativo ao disco `public`
    public function isTracked(string $table, int|string $id): bool;
    public function tracked(string $table, ?string $module = null): array;       // ids (string)
    public function untrack(string $table, int|string $id): void;
    public function trackedCounts(?string $module = null): array;                // tabela => total
    public function trackedModules(): array;
    public function purgeTracked(?string $module = null): array;                 // apaga e devolve contagens
}
```

`ShowcaseRng` (`$ctx->rng()`): `int($min, $max)`, `float($min, $max, $decimals = 2)`, `chance(float $p)`, `pick(array)`,
`pickMany(array, int)`, `shuffle(array)`, `weighted(array $chave_peso)`, `reseed(int)`, `seed()`. É um Mt19937 isolado: não mexe em `mt_rand`.

Pontos de atenção:

- `moment()` usa por padrão uma distribuição de horário de corredor (5-8h, 12-13h, 17-20h). Passe `$hourWeights`
  (`hora => peso`) para outros casos (ex.: chat à noite).
- `users()` vem do registro (`showcase_records`), então funciona com `--only` desde que o módulo `users` tenha rodado
  alguma vez. Não crie usuários fora do `UsersModule`: peça uma persona nova ali.
- `faker()` exige `fakerphp/faker`, que é dependência de desenvolvimento e **não existe na imagem de produção**
  (`composer install --no-dev`). Para rodar em produção use só `rng()` e listas de textos próprias; o `UsersModule`
  faz assim.
- `track()` aceita `track($model)` (usa tabela e chave do model) ou `track('tabela', $id)`. Tabelas sem coluna `id`
  (chave composta): grave o id composto como string (`"12:34"`) e **sobrescreva `purge()`** para apagá-las; o purge
  genérico faz `delete where id in (...)`.
- Arquivos: `images()->pick()` já chama `trackFile()`. Se gravar algum arquivo por conta própria, chame `trackFile()`.
- O purge genérico apaga, do registro mais novo para o mais antigo, linhas de `posts`/`activities`/`comments` pelo model
  (hooks) e as demais por `DB::table`. Usuários demo saem pela Action `DeleteUserAccount` (e as assinaturas fictícias
  antes dela, para nunca chamar o Stripe), e só se o e-mail terminar em `@demo.example.com` e não for o super-admin.

## ShowcaseImages (`$ctx->images()`)

```php
public function pick(string $category, int|string $seed, string $folder = 'posts', ?string $kind = null): array;
// => ['path','url','storage','category','kind','folder','source','license','author','page','fallback']
public function variations(string $category): int;
public function isPlaceholder(): bool;
public function stats(): array;
```

Categorias fixas: `avatar_male`, `avatar_female`, `cover_outdoor`, `run_road`, `run_trail`, `run_group`, `run_race`,
`cycling`, `walking`, `gym_strength`, `stretching_recovery`, `medal_finish`, `shoes_gear`, `food_healthy`,
`scenery_sunrise`, `club_group`, `event_meetup`, `chat_photo`.

`$folder` é um nome lógico que vira a pasta real do disco `public` que o app (controllers, `DeleteUserAccount` e
`storage:prune-orphans`) usa:

| `$folder` | Pasta real | Como gravar no banco |
| --- | --- | --- |
| `avatars` | `profiles/` (kind `avatar`, 512x512) | `profiles.image` = `path` |
| `covers` | `covers/` (kind `cover`, 1600x600) | `profiles.cover_image` = `path` |
| `posts`, `activities` | `activities_media/` | `posts.media` / `activities.media` = lista de `url` (URL absoluta, como o endpoint de upload devolve) |
| `stories` | `stories/` | `stories.image_url` = `url` |
| `chat` | `messages/images/` | `messages.file_path` = `storage` (`storage/messages/images/x.jpg`), `type = 'image'` |
| `comments` | `comments/media/` | `comments.media_path` = `path` |
| `clubs` | `clubs/` | `clubs.image` / `clubs.avatar` = `path` |
| `events` | `events/` | `schedules.photo` = `path` |
| `challenges` | `challenges/` | `challenges.image` = `path` |

Uma pasta literal fora da tabela também funciona, mas só use as acima: o `DeleteUserAccount` e o prune só conhecem essas.

Comportamento: o `$seed` escolhe a entrada do manifesto e dá o nome determinístico do arquivo
(`sha1(categoria|seed|url)`); dentro do módulo uma foto já usada é evitada enquanto houver outra na categoria; o
download tem timeout curto, 2 tentativas e `User-Agent: OraRunShowcase/1.0`, é recomprimido em JPEG (qualidade 82) e a
origem é cacheada em `storage/app/showcase-cache/` (git-ignored). Sem rede, ou com download inválido, gera uma imagem
de reserva com GD (`fallback: true`); depois de 3 falhas de rede seguidas o download é desligado na execução. Use
seeds diferentes e descritivos (`$slug.'-post-3'`) para obter arquivos diferentes; a mesma seed devolve o mesmo arquivo.

Manifesto `database/seeders/Showcase/images.json`:

```json
{ "version": 1, "categories": { "<categoria>": [ { "url": "https://...", "source": "unsplash|pexels|randomuser|wikimedia|picsum", "license": "texto curto", "author": "nome ou null", "page": "url da página ou null", "tags": ["..."] } ] } }
```

Enquanto o manifesto for o provisório (`"placeholder": true`, picsum), o comando avisa na saída.

## Personas

`Personas::all()` (lista), `Personas::bySlug()`, `Personas::find($slug)`, `Personas::withTrait($trait)`, `Personas::cities()`.
Campos: `slug` (`nome.sobrenome`, vira o e-mail), `name`, `nickname`, `gender`, `age`, `birth_date`, `city`, `state`, `lat`,
`lng` (ponto de treino típico da cidade), `ddd`, `level` (`iniciante`/`intermediário`/`avançado`/`elite-amador`), `sport`
(`corrida de rua`/`trail`/`ciclismo`/`caminhada`), `goal`, `bio`, `pace` (min/km típico; ciclismo: 2.4 = 25 km/h),
`weekly_km`, `hour`/`period` (horário preferido), `height`, `weight`, `plan` (`free`/`monthly`/`annual`), `role`
(`user`/`manager`), `status` (`active`/`banned`/`suspended`), `privacy` (padrão das atividades/posts), `joined_days_ago`,
`traits` (`influencer`, `moderator`, `banned`, `suspended`, `new_account`, `private`).

Elenco: 36 pessoas; 2 influenciadoras (`fernanda.bastos`, `priscila.andrade`), 1 moderadora (`claudia.ribeiro`, papel
`manager`, não `admin`, para não deixar um admin de senha desconhecida), 1 banida (`diego.machado`), 1 suspensa
(`simone.pacheco`), 1 conta nova sem atividades (`isabela.furtado`, criada há 2 dias), 2 com privacidade restrita
(`beatriz.nogueira` = `followers`, `marcelo.tavares` = `private`; o app guarda privacidade por atividade/post, não por
perfil, então use `persona['privacy']` ao criar o conteúdo delas). Não existe "privacy zone" no backend. Novas personas
só em `Personas.php` (não renumere nem renomeie slugs existentes: são chaves do registro e dos e-mails).

## Convenções de dados

- E-mails: `<slug>@demo.example.com` (domínio reservado, nunca entrega). Telefones `(DD) 9xxxx-xxxx` aleatórios.
  `users.name` é o nome completo; `profiles.last_name` fica vazio.
- Senhas: aleatórias e imprevisíveis por padrão (`Str::random(40)`, nunca impressas nem registradas). Só se a env
  `SHOWCASE_PASSWORD` estiver definida (uso local) todos usam essa senha; em produção ela é ignorada.
- Papéis e status ficam em `profiles.role`/`profiles.status`. `profiles.plan` (`free`/`monthly`/`annual`) é o que o
  painel usa para premium; os usuários pagos também têm `subscriptions`/`subscription_items` fictícios (`sub_showcase_*`,
  `si_showcase_*`, status `active`), sem Stripe. `payment_histories` fica para o módulo Operations (use `stripe_payment_id`
  `pi_showcase_*`). Nunca crie `SubscriptionPlan` (apareceria na lista de planos dos usuários reais).
- Marca: o que o showcase cria é identificado pelo registro `showcase_records` (`module`, `table_name`, `record_id`,
  `extra`), não por coluna nas tabelas. Para o conteúdo em tabelas com autor, o autor demo já o identifica.

## Rodar e testar localmente (sqlite temporário)

Nunca use o sqlite do projeto nem o banco/porta de outros projetos, e não crie/copie/leia `.env`:

```bash
export APP_KEY=$(php artisan key:generate --show --no-ansi)
export DB_CONNECTION=sqlite DB_DATABASE="C:/Users/<voce>/AppData/Local/Temp/showcase-<modulo>.sqlite" APP_ENV=local
rm -f "$DB_DATABASE"; touch "$DB_DATABASE"
php artisan migrate:fresh --force
php artisan showcase:seed --only=users,<seu-modulo>   # o dono (super-admin) não existe neste banco: crie um se quiser testar OwnerView
php artisan showcase:purge --dry-run
php artisan showcase:purge                            # confira que as contagens das tabelas voltam ao inicial
```

As fotos gravadas vão para `storage/app/public` do projeto; o `showcase:purge` as remove (confira com `git status`: o
conteúdo de `storage/app/public` é ignorado pelo git). Testes: `php artisan test --compact` (sqlite em memória; ~600 avisos
inofensivos de `file_get_contents(.env)`; sucesso = 0 failed). Em testes use `Storage::fake('public')` e
`Http::fake(['*' => Http::response('', 404)])` (imagens de reserva, sem rede), e chame o comando com
`$this->artisan('showcase:seed', ['--only' => ['users', 'meumodulo']])`. Os testes do seu módulo ficam em
`tests/Feature/Showcase/`; teste idempotência (rodar duas vezes mantém as contagens) e que o purge devolve as contagens
de todas as tabelas ao estado inicial.

## Módulos previstos e dependências

| Módulo (`name()`) | Cria | `dependsOn()` |
| --- | --- | --- |
| `users` | usuários, perfis, planos/assinaturas fictícias, seguidores, bloqueios, vínculos do dono | (nenhuma) |
| `activities` | atividades com rota GPS, estatísticas, fotos, marcações, curtidas e comentários nas atividades | `users` |
| `clubs` | clubes, membros, pedidos de entrada, eventos do clube e confirmações, treinos em grupo | `users` |
| `programs` | desafios (e participação), metas, planos de treino (e matrículas), agenda/schedules | `users` |
| `segments` | segmentos e esforços (a partir das atividades) | `users`, `activities` |
| `feed` | posts, enquetes e votos, comentários, curtidas, salvos, stories | `users`, `activities`, `clubs` |
| `chat` | mensagens diretas, anexos, conversas arquivadas, grupos (se existirem) | `users` |
| `operations` | suporte (tickets/respostas), denúncias, notificações do painel, pagamentos fictícios | `users`, `activities`, `feed`, `chat`, `clubs` |
| `ownerview` | o que o dono precisa ver na própria conta: atividades, feed, notificações, mensagens, pedidos | todos os anteriores |

Ordem de execução resultante: `users`, `activities`, `clubs`, `programs`, `segments`, `feed`, `chat`, `operations`,
`ownerview` (empates em ordem alfabética). Declare em `dependsOn()` apenas o que você realmente lê; uma dependência
inexistente ou circular derruba o comando. Com `--only`, um módulo cuja dependência não foi selecionada assume que ela
já rodou antes (o comando avisa).

O purge percorre os módulos na ordem inversa, então dependentes saem antes das dependências, e `users` por último
(os usuários demo saem pela Action `DeleteUserAccount`, que também apaga arquivos e cascata de dados).
