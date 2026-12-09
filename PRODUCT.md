# Product

<!-- impeccable:product-schema 1 -->

<!-- Inferido do pedido do dono e do código: nenhum campo abaixo passou por entrevista. Marcado [inferido] onde é hipótese. -->

## Platform

web

## Stack
Laravel 13 (PHP 8.4), Livewire 4, Volt, Blade, Flux (componentes nativos), Tailwind 4, Vite 8, Pest. Já definido pelo projeto; não muda.

## Users
Administradores e gerentes do app de corrida Ora Run, trabalhando em desktop (e eventualmente no celular), entre tarefas curtas e repetidas: moderar denúncias, atender suporte, gerir usuários, desafios, categorias, planos de treino, segmentos e clubes. [inferido]

## Product Purpose
Painel de administração do app Ora Run: é a ferramenta interna que mantém o catálogo e a comunidade do app em ordem. Sucesso é concluir cada tarefa rápido e sem erro, com a mesma estrutura de telas do admin do ORAX (menu lateral por grupos, cabeçalho de página, listas, modais de formulário).

## Positioning
Uma ferramenta interna de operação, não um site: o visual é do dono (referência FoldCraft) e a estrutura é a do admin do ORAX, para que quem opera os dois painéis encontre as coisas no mesmo lugar.

## Operating Context
Mesma estrutura do admin do ORAX (repositório oraxadmin, somente leitura para nós): menu lateral configurado em arquivo, grupos de itens, cabeçalho de página com ação principal à direita, abas entre páginas irmãs, listas com busca/filtros/ações em massa, formulários em modal, textos em português do Brasil.

## Capabilities and Constraints
- Telas atuais: Painel, Usuários, Desafios, Categorias, Planos de treino, Segmentos, Clubes, Chat, Denúncias, Suporte, Metas, Calendário, Perfil e Configurações, Assinatura, Login.
- Removidas por decisão do dono: Feed, Comentários, Stories e Atividades (telas do admin).
- Claro e escuro, alternados por botão no cabeçalho.
- Textos da interface em português; código e identificadores em inglês.
- Não alterar o ORAX; só ler o código dele.

## Brand Commitments
O visual segue a imagem de referência do dono (FoldCraft): fundo off-white, ouro nos botões principais, azul nos secundários, cantos chanfrados, filetes finos, rótulos em caixa alta, fonte técnica itálica nos títulos, menu numerado e painel de status. Nome na interface: Ora Run.

## Evidence on Hand
Imagem de referência do dono (FoldCraft) e o admin do ORAX em `~/Herd/oraxadmin` (DESIGN.md, componentes `x-ui.*` e `x-admin.*`, `config/admin_sidebar.php`). Não há logo do Ora Run para o painel além do que já está em `public/`.

## Product Principles
1. Operar primeiro: a interface some na tarefa; o estilo aparece nos detalhes (cantos, filetes, rótulos), não em enfeites.
2. Mesma estrutura em todo o painel: um botão, um modal, uma lista, um cabeçalho de página.
3. Interface enxuta: sem slogans nem textos explicativos longos; se ficar incompreensível, o layout é o problema.
4. Nada de código do ORAX é alterado.

## Accessibility & Inclusion
Contraste mínimo 4,5:1 no texto, foco visível por teclado, tema claro e escuro. [inferido]
