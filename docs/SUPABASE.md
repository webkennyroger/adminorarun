# Painel Ora sobre o banco Supabase

O app Ora (Flutter) fala direto com o Supabase. Este painel Laravel **não é mais a API do app**: ele é a
ferramenta do administrador para ver e moderar os dados do app e gerir o catálogo.

## Dois bancos

| Conexão | Banco | O que guarda | Quem manda no esquema |
|---|---|---|---|
| `sqlite` (padrão) | arquivo local do painel | administradores (`users`), sessões, cache, filas | migrações do Laravel (`database/migrations`) |
| `supabase` | Postgres do Supabase | tudo do app: perfis, atividades, posts, denúncias, clubes, desafios... | migrações do **app** (`supabase/migrations` do repositório `orarun`) |

Regra de ouro: **o painel nunca cria, altera nem apaga tabelas do Supabase.** Se faltar coluna, tabela ou
função, escreva o pedido no relatório; a migração é feita no repositório do app.

## Modelos

Os modelos de dados do app ficam em `app/Models/Supabase/` e estendem `SupabaseModel` (conexão
`supabase`, sem timestamps automáticos, ids em string/uuid ou bigint). Eles **não substituem** o `User`
do painel (administrador).

- Usuários do app: `auth.users` (e-mail) + `public.profiles` (nome, apelido, avatar) + `private.account_flags`
  (status da conta). Os ids são `uuid`.
- Conteúdo (`posts`, `activities`, `comments`, `stories`, `messages`, `clubs`...): ids `bigint`.
- Mídia: o banco guarda o **caminho** no Storage; a URL pública é
  `{SUPABASE_URL}/storage/v1/object/public/{bucket}/{caminho}`. Bucket `chat` é privado.

## Papel do painel no banco

Em produção o painel conecta com um papel próprio (`admin_panel`), pelo pooler do Supabase, e não com o
`postgres`. Localmente usa `postgres` (`127.0.0.1:54322`). O papel ignora a RLS e tem só os GRANTs de que o
painel precisa (ver migração `admin_panel_role` no repositório do app).
Por isso o painel lê o e-mail e o último acesso pela view `private.admin_auth_users` (não acessa o schema `auth`)
e nunca lê `route`/`route_preview` das atividades nem o texto das mensagens. A senha do papel é definida fora do git
e fica só no `.env.docker` do servidor.

## Administradores do painel

O `User` do painel (sqlite) é só administrador: login pelo Fortify (e-mail e senha, 2FA opcional, troca de
senha). **Não há cadastro público, login social, API móvel nem cobrança.** O papel fica em `users.role`
(`admin` ou `manager`); só esses dois acessam as telas.

O primeiro administrador sai do seeder `AdminSeeder`, que lê `ADMIN_EMAIL` e `ADMIN_PASSWORD` do ambiente
(`config/admin.php`):

```
ADMIN_EMAIL=voce@exemplo.com
ADMIN_PASSWORD=uma-senha-com-8-ou-mais-caracteres
php artisan migrate --force
php artisan db:seed --force
```

Ele só cria o administrador se ainda não existir nenhum, valida e-mail e senha (mínimo de 8 caracteres) e nunca
escreve a senha em log nem na saída. Depois do primeiro acesso, tire `ADMIN_PASSWORD` do ambiente.

## Telas e ações

| Rota | Tela |
|---|---|
| `dashboard` | contagens do Supabase (usuários, ativos em 7 dias, novos em 7/30 dias, atividades, posts, clubes, denúncias abertas) e gráfico de cadastros; se o Supabase não responde, mostra um aviso |
| `admin.users.index` / `admin.users.show` | usuários do app: busca por nome, apelido e e-mail, filtro por estado da conta, perfil, contagens e últimas denúncias |
| `admin.audit.index` | auditoria das ações do administrador (`admin_audit_logs`), com filtro por ação e administrador |
| `admin.reports.index` | denúncias: filtros, detalhe com o snapshot, resolver, descartar, remover conteúdo e suspender autor (nota obrigatória) |
| `admin.feed.index`, `admin.comments.index`, `admin.stories.index`, `admin.activities.index` | moderação de posts/enquetes, comentários, stories e atividades; remoção apaga a linha e a mídia do Storage |
| `admin.chat.index` | somente leitura: mensagens denunciadas (snapshot) e contagens; nunca o texto das conversas |
| `admin.challenges.*`, `admin.categories.*`, `admin.plans.*`, `admin.segments.*`, `admin.clubs.*`, `admin.blocked-terms.*` | catálogo e regras do app |

Suspender e reativar conta mudam `private.account_flags.status` (`banned` e `active`; o banco espelha em
`auth.users.banned_until` por trigger), exigem um motivo e ficam na auditoria. O painel **não exclui contas**:
a exclusão é a Edge Function `delete-account` do app (apaga `auth.users` e o Storage da pasta `{uid}/`).

## Menu

`App\Helpers\MenuHelper` monta o menu. As entradas dos módulos de outras áreas só aparecem quando a rota existe
(`Route::has`), com estes nomes: `admin.reports.index`, `admin.feed.index`, `admin.comments.index`,
`admin.stories.index`, `admin.chat.index`, `admin.activities.index`, `admin.challenges.index`,
`admin.categories.index`, `admin.plans.index`, `admin.segments.index`, `admin.clubs.index`,
`admin.blocked-terms.index`, `admin.audit.index`.

## Testes

Testes em Pest. O que usa o banco do app roda contra o Supabase **local** (`supabase start`, porta 54322) e
sempre dentro de transação (trait `Tests\Concerns\InteractsWithSupabase`, que também tem `createAppUser()`), então nada
fica no banco. Os dados de teste entram por SQL direto (um insert em `auth.users` já cria o perfil por trigger).

## Variáveis (.env)

```
SUPABASE_DB_HOST / PORT / DATABASE / USERNAME / PASSWORD / SSLMODE   conexão do banco do app
SUPABASE_URL                                                         base das URLs de mídia e da API de Storage
SUPABASE_SERVICE_ROLE_KEY                                            só no servidor (upload do catálogo)
ADMIN_EMAIL / ADMIN_PASSWORD                                         primeiro administrador (AdminSeeder)
```

Nunca commite `.env`. Contrato completo das tabelas: `supabase/ESQUEMA.md` no repositório do app.
