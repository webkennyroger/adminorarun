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

## Testes

Testes em Pest. O que usa o banco do app roda contra o Supabase **local** (`supabase start`, porta 54322) e
sempre dentro de transação (`$connectionsToTransact = ['supabase']`), então nada fica no banco. Os dados de
teste entram por SQL direto (um insert em `auth.users` já cria o perfil por trigger).

## Variáveis (.env)

```
SUPABASE_DB_HOST / PORT / DATABASE / USERNAME / PASSWORD / SSLMODE   conexão do banco do app
SUPABASE_URL                                                         base das URLs de mídia e da API de Storage
SUPABASE_SERVICE_ROLE_KEY                                            só no servidor (upload do catálogo)
```

Nunca commite `.env`. Contrato completo das tabelas: `supabase/ESQUEMA.md` no repositório do app.
