---
name: Ora Run Admin
description: Painel interno do Ora Run como mesa de precisão em papel quente, com filetes de 1px, cantos chanfrados, ouro para agir e azul para navegar.
colors:
  gold: "#c19a3d"
  gold-hi: "#d9b866"
  gold-edge: "#a98428"
  gold-ink: "#85641c"
  on-gold: "#2a2208"
  fold-blue: "#3a6bd0"
  fold-blue-soft: "#e8eefb"
  ground: "#f4f4f1"
  panel: "#fbfbf9"
  elevated: "#eeeee9"
  field: "#ffffff"
  line: "#d8d8d2"
  line-subtle: "#e6e6e0"
  line-strong: "#b9b9b1"
  line-input: "#94969f"
  ink: "#15161a"
  ink-soft: "#4a4c54"
  ink-muted: "#6b6d75"
  success: "#2f8f5b"
  success-ink: "#26784b"
  success-soft: "#e6f4ec"
  warning: "#b8741a"
  warning-ink: "#8f5a12"
  warning-soft: "#faefd9"
  danger: "#c93a3a"
  danger-ink: "#a82f2f"
  danger-soft: "#fbe9e9"
  dark-ground: "#101114"
  dark-panel: "#16171b"
  dark-elevated: "#1d1f24"
  dark-line: "#2a2c33"
  dark-ink: "#ececea"
  dark-gold: "#d1ac52"
  dark-fold-blue: "#6b93e6"
typography:
  display:
    fontFamily: "Chakra Petch, JetBrains Mono Variable, ui-sans-serif, system-ui, sans-serif"
    fontSize: "2.125rem"
    fontWeight: 700
    lineHeight: 1
    letterSpacing: "0.02em"
  display-numeral:
    fontFamily: "Chakra Petch, JetBrains Mono Variable, ui-sans-serif, system-ui, sans-serif"
    fontSize: "2.5rem"
    fontWeight: 700
    lineHeight: 1
    letterSpacing: "0.01em"
  title:
    fontFamily: "Chakra Petch, JetBrains Mono Variable, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.125rem"
    fontWeight: 700
    lineHeight: 1.25
    letterSpacing: "0.01em"
  body:
    fontFamily: "JetBrains Mono Variable, ui-monospace, SFMono-Regular, Menlo, Consolas, monospace"
    fontSize: "13px"
    fontWeight: 400
    lineHeight: 1.6
  data:
    fontFamily: "JetBrains Mono Variable, ui-monospace, SFMono-Regular, Menlo, Consolas, monospace"
    fontSize: "1.375rem"
    fontWeight: 500
    lineHeight: 1.25
    letterSpacing: "0.02em"
    fontFeature: "tnum"
  label:
    fontFamily: "JetBrains Mono Variable, ui-monospace, SFMono-Regular, Menlo, Consolas, monospace"
    fontSize: "0.6875rem"
    fontWeight: 600
    lineHeight: 1.3
    letterSpacing: "0.14em"
rounded:
  none: "0"
  chamfer-sm: "5px"
  chamfer: "8px"
spacing:
  xs: "4px"
  sm: "8px"
  md: "12px"
  lg: "20px"
  xl: "24px"
components:
  button-primary:
    backgroundColor: "{colors.gold}"
    textColor: "{colors.on-gold}"
    typography: "{typography.label}"
    rounded: "{rounded.chamfer}"
    height: "40px"
    padding: "0 22px"
  button-primary-hover:
    backgroundColor: "{colors.gold-hi}"
  button-secondary:
    backgroundColor: "{colors.panel}"
    textColor: "{colors.fold-blue}"
    typography: "{typography.label}"
    rounded: "{rounded.chamfer}"
    height: "40px"
    padding: "0 22px"
  button-secondary-hover:
    backgroundColor: "{colors.fold-blue-soft}"
  button-danger:
    backgroundColor: "{colors.danger}"
    textColor: "#ffffff"
    typography: "{typography.label}"
    rounded: "{rounded.chamfer}"
    height: "40px"
    padding: "0 22px"
  button-ghost:
    textColor: "{colors.ink-soft}"
    typography: "{typography.label}"
    rounded: "{rounded.chamfer}"
    height: "40px"
    padding: "0 22px"
  card:
    backgroundColor: "{colors.panel}"
    textColor: "{colors.ink}"
    rounded: "{rounded.chamfer}"
    padding: "20px"
  field:
    backgroundColor: "{colors.field}"
    textColor: "{colors.ink}"
    typography: "{typography.body}"
    rounded: "{rounded.none}"
    height: "40px"
    padding: "8px 12px"
  badge:
    backgroundColor: "{colors.elevated}"
    textColor: "{colors.ink-soft}"
    typography: "{typography.label}"
    rounded: "{rounded.none}"
    padding: "4px 10px"
  table-head:
    backgroundColor: "{colors.elevated}"
    textColor: "{colors.ink-muted}"
    typography: "{typography.label}"
    padding: "12px 16px"
  sidebar:
    backgroundColor: "{colors.panel}"
    textColor: "{colors.ink-soft}"
    width: "272px"
---

# Design System: Ora Run Admin

## Overview

**Creative North Star: "A Mesa de Precisão"**

O painel é uma prancheta de papel claro: ground off-white quente, painéis um tom acima, filetes de 1px no lugar de sombras e quinas cortadas em vez de cantos arredondados. É uma ferramenta de operação, densa e calma, onde cada cor tem função: ouro age, azul navega e informa. Claro e escuro são o mesmo desenho em duas luzes, alternado pela classe `dark` no `<html>`; o escuro mantém ouro e azul, apenas mais claros.

A voz é técnica e enxuta. Títulos em Chakra Petch itálico, rótulos e dados em JetBrains Mono, tudo em português. A estrutura copia a do admin do ORAX (menu lateral por grupos, cabeçalho de página com a ação principal à direita, abas entre páginas irmãs, listas em painel, formulários em modal); a pele é a referência FoldCraft do dono. O que o build entregou diverge do plano em um ponto: o texto corrido é 13px mono, não um corpo proporcional.

**Key Characteristics:**
- Filete de 1px e canto chanfrado como linguagem de forma; sombra só em sobreposição.
- Dois acentos com função fixa: ouro (agir), azul (navegar, informar, foco).
- Mono para corpo, dados e rótulos; display itálico só para títulos e numerais grandes.
- Rótulos em caixa alta com tracking largo como textura de interface.
- Menu lateral numerado (01, 02...) por grupo; marca de canto ouro no item ativo.

## Colors

Neutros quentes de papel e tinta, um ouro fosco que age e um azul "fold" que orienta. Estados (verde, âmbar, vermelho) são sóbrios e sempre acompanham texto.

### Primary
- **Ouro de Ação** (`gold` #c19a3d, gradiente de 100° até `gold-hi` #d9b866, borda `gold-edge` #a98428): botão primário, caixa marcada, dia selecionado, sublinhado da aba ativa, marca de canto do item ativo. Texto sobre ouro é `on-gold` (#2a2208). Texto ouro sobre papel usa `gold-ink` (#85641c).
- **Azul Fold** (`fold-blue` #3a6bd0, fundo suave `fold-blue-soft` #e8eefb): botão secundário, links, números de status, anel de foco, filete curto da régua de seção, hover de linha (7% de azul).

### Neutral
- **Papel Ground** (`ground` #f4f4f1): fundo da página.
- **Papel Painel** (`panel` #fbfbf9): cards, menu lateral, modais, cabeçalhos.
- **Papel Elevado** (`elevated` #eeeee9): cabeçalho e rodapé de tabela, hover de botão fantasma, caixa de ícone.
- **Campo** (`field` #ffffff): fundo de inputs.
- **Filetes** (`line` #d8d8d2; `line-subtle` #e6e6e0 entre linhas de tabela; `line-strong` #b9b9b1; `line-input` #94969f na borda de campos).
- **Tinta** (`ink` #15161a texto; `ink-soft` #4a4c54; `ink-muted` #6b6d75 rótulos e placeholders).

### Estados
- **Sucesso** `success` #2f8f5b, texto `success-ink` #26784b, fundo `success-soft` #e6f4ec.
- **Aviso** `warning` #b8741a, texto `warning-ink` #8f5a12, fundo `warning-soft` #faefd9.
- **Perigo** `danger` #c93a3a, texto `danger-ink` #a82f2f, fundo `danger-soft` #fbe9e9.

### Escuro
Grafite `dark-ground` #101114, `dark-panel` #16171b, `dark-elevated` #1d1f24, filete `dark-line` #2a2c33, tinta `dark-ink` #ececea, ouro `dark-gold` #d1ac52, azul `dark-fold-blue` #6b93e6. Os fundos "soft" do escuro são opacos de propósito (o chanfro pinta o fundo por cima do filete; translúcido deixaria o filete aparecer).

### Named Rules
**A Regra Ouro Age, Azul Informa.** Ouro só em ação e seleção; azul só em navegação, informação e foco. Nunca ouro como cor de dado nem azul como botão principal.
**A Regra do Papel Quente.** Todo neutro, inclusive zinc, gray, slate, neutral e stone herdados do Flux e das telas antigas, aponta para a escala `paper`. Nenhum cinza frio.
**A Regra do Par Claro e Escuro.** Todo valor de cor nasce como variável semântica (`--bg-panel`, `--text-primary`, `--accent-gold`...) com versão em `:root` e em `.dark`; não se escreve hex em componente novo.

## Typography

**Display Font:** Chakra Petch (700 itálico; com JetBrains Mono, sans-serif de fallback)
**Body Font:** JetBrains Mono Variable (com ui-monospace, Menlo, Consolas)
**Label/Mono Font:** a mesma JetBrains Mono, em caixa alta com tracking

**Character:** Um display angular e inclinado sobre um corpo monoespaçado: prancheta de engenharia, não revista. Mono em tudo que é dado faz as colunas alinharem sem esforço.

### Hierarchy
- **Display** (700 itálico, 1.75rem até 2.125rem no sm+, 1.0, caixa alta, tracking 0.02em): título h1 de cada página.
- **Display numeral** (700 itálico, 2.5rem; 1.875rem no card compacto, 1.0, tabular): total grande do cartão de métrica.
- **Title** (700 itálico, 1.125rem, caixa alta): título de modal e de marca.
- **Body** (400, 13px, 1.6): texto corrido, itens de menu, células; campos usam 0.8125rem/1.5.
- **Data** (500, 1.375rem, tabular, tracking 0.02em): números de status em azul; células de tabela usam números tabulares.
- **Label** (600, 0.6875rem, 1.3, tracking 0.14em, caixa alta): cabeçalhos de tabela, títulos de card, cabeçalhos de grupo do menu, abas, botões, badges (10px).

### Named Rules
**A Regra dos Dois Registros.** Display itálico é só para título de página, de modal e numeral grande; todo o resto é mono. Nunca itálico em texto corrido.
**A Regra do Número Tabular.** Todo número de dado usa `tnum`/`num` (tabular, tracking 0.02em) para que colunas e contadores não saltem.

## Layout

Casca fixa: menu lateral de 272px (84px no trilho só com ícones) à esquerda, cabeçalho no topo, conteúdo à direita. Abaixo de xl (1280px) o menu vira gaveta com fundo escuro, aberta por botão no cabeçalho e fechada por Esc. Breakpoints: 375, 425, 640, 768, 1024, 1280, 1536 e 2000px.

Cada página abre com o cabeçalho padrão: trilha opcional, título display à esquerda, ação primária ouro sempre à direita, abas (de `admin_tabs`) com sublinhado ouro ou, sem abas, a régua azul curta de 28px, em seguida 24px de respiro. Listas vêm em painel com busca, filtros e ações em massa; formulários vão em modal. Ritmo de espaçamento em múltiplos de 4px: 12px entre itens de menu e controles, 20px (p-5) de padding de card, 24px entre blocos, 16px e 12px de padding de célula. No celular a linguagem não muda: o menu vira gaveta e o painel de status cai de 4 para 2 colunas.

## Elevation & Depth

Plano por padrão. A profundidade vem de tom (ground, panel, elevated) e de filete de 1px, não de sombra. Sombra existe só em sobreposição que flutua sobre a página.

### Shadow Vocabulary
- **Sobreposição** (`0 18px 40px -12px rgba(21,22,26,0.28), 0 2px 6px rgba(21,22,26,0.08)`; no escuro `0 18px 40px -12px rgba(0,0,0,0.7), 0 0 0 1px #2a2c33`): menus suspensos e modais.
- **Tooltip** (`0 8px 20px -6px rgba(16,17,20,0.25)`): tinta com texto de papel, quina viva.
- **Foco de campo** (`0 0 0 1px` na cor de foco, mais borda trocada): campo em foco; erro troca para perigo.

### Named Rules
**A Regra do Filete no Lugar da Sombra.** Card, painel e botão nunca levam sombra no repouso. Separação é filete de 1px ou mudança de tom.

## Shapes

Quinas cortadas em 45°, nunca arredondadas. O chanfro tem 8px (`.chamfer`), 5px nos pequenos (`.chamfer-sm`) e 4/6/10px nos botões xs/sm/lg. A forma padrão corta o canto superior esquerdo e o inferior direito ("/"); a variante alt corta superior direito e inferior esquerdo ("\") e é usada em modal e faixa de status para alternar o ritmo. O filete de 1px é desenhado por duas camadas (borda e fundo com o mesmo recorte), então o elemento em si não é recortado e anéis de foco e menus saem inteiros. Todos os `--radius-*` do tema valem 0; campos, caixas de seleção, badges, tabelas e tooltips têm quina viva. Pontos de estado (7px) são redondos, por serem pontos.

## Components

### Buttons
- **Shape:** chanfro "/" (8px; 4/6/10px em xs/sm/lg), altura 40px (26, 32, 48px), padding 0 22px.
- **Primary:** ouro em gradiente, borda `gold-edge`, rótulo `on-gold` em Label. Um por tela, no canto superior direito.
- **Secondary:** painel com contorno azul e rótulo azul; hover preenche com `fold-blue-soft`.
- **Danger:** vermelho cheio com rótulo branco (claro) ou escuro (no tema escuro).
- **Ghost:** sem contorno, rótulo `ink-soft`; hover mostra fundo elevado e filete.
- **Link:** azul, sublinhado de 1px com offset de 4px, 2px no hover.
- **Estados:** hover por brilho (+6%, primário e perigo), ativo escurece 6%, desabilitado a 50% e dessaturado.

### Cards / Containers
- **Corner Style:** chanfro "/" de 8px (padrão), variantes alt, all e none.
- **Background:** `panel`; tons opcionais azul suave, ouro a 12% e ground.
- **Shadow Strategy:** nenhuma; ver Elevation & Depth.
- **Border:** filete de 1px `line`.
- **Internal Padding:** 20px; cabeçalho de 20px por 12px com título em Label e filete inferior; rodapé com filete superior. Conteúdo que encosta nos cantos (tabela, imagem) vai em `chamfer-clip`.

### Inputs / Fields
- **Style:** fundo branco (`field`), borda de 1px `line-input`, quina viva, altura mínima 40px, texto 13px mono.
- **Focus:** borda e anel de 1px na cor azul de foco; hover escurece a borda para `ink-muted`.
- **Error / Disabled:** borda e anel `danger`; desabilitado a 55% com fundo elevado. Caixa de seleção própria de 17px, marcada em ouro.

### Navigation
- **Menu lateral:** painel de 272px com borda direita; marca no topo (64px); grupos recolhíveis com cabeçalho em Label; itens de 40px com número mono 01, 02... (azul quando ativo). Ativo tem fundo de hover azul suave, texto em semibold e triângulo ouro de 7px no canto superior direito. No trilho (84px) o número vira ícone e o grupo vira filete.
- **Abas de página:** Label, sublinhado de 2px; ativa em ouro com tinta plena, inativas em `ink-muted`.
- **Mobile:** gaveta com fundo escuro (`--bg-overlay`).

### Badges e pontos de estado
Etiqueta quadrada em Label (10px), fundo suave, texto `*-ink` e borda a 40-55% da cor; variantes neutra, primária (ouro), info (azul), sucesso, aviso e perigo, com ponto opcional. O ponto de estado de 7px indica pronto, atenção, erro ou parado.

### Tabelas
Cabeçalho em Label `ink-muted` sobre `elevated`; linhas separadas por filete sutil, células com 13px e 16px de padding, hover em azul a 7%, linha selecionada em `fold-blue-soft`, rodapé com paginação sobre `elevated`.

### Painel de status e cartão de métrica (assinatura)
Faixa chanfrada "\" com título e ponto de estado à esquerda e 3 a 4 números em azul mono, cada um com rótulo em Label e separados por filetes verticais. O cartão de métrica mostra o número em display itálico, variação em verde ou vermelho com seta, e gráfico de área suave em azul. Números sobem de 0 ao carregar.

### Modal
Painel chanfrado "\", cabeçalho com ícone em caixa chanfrada azul suave, título em Title caixa alta, filete inferior, sombra de sobreposição e fundo `--bg-overlay`.

## Do's and Don'ts

### Do:
- **Do** usar ouro só na ação principal da tela (um botão primário, no canto superior direito) e em seleção.
- **Do** usar azul para navegar, informar, foco e números de status.
- **Do** separar superfícies com filete de 1px `line` e mudança de tom; reservar sombra para menus e modais.
- **Do** chanfrar botões e painéis com `.chamfer` (8px) ou `.chamfer-sm` (5px); alternar "/" e "\" para dar ritmo.
- **Do** escrever todo número de dado em mono tabular e todo título de página em Chakra Petch 700 itálico caixa alta.
- **Do** definir toda cor nova como variável semântica com valor em `:root` e em `.dark`, e conferir contraste de 4,5:1 do texto de estado (use as variantes `*-ink`).
- **Do** manter o foco visível: contorno de 2px azul com offset de 2px.

### Don't:
- **Don't** usar `rounded-*` (exceto pontos de estado), cantos arredondados, cards com sombra ou verde de dashboard genérico: o template de painel arredondado é o que este desenho recusa.
- **Don't** usar ouro como cor de dado nem azul como botão primário.
- **Don't** introduzir cinza frio, preto puro ou branco puro fora do campo de formulário.
- **Don't** usar itálico fora de título, numeral grande e marca.
- **Don't** colocar fundo translúcido sob um chanfro no tema escuro: use o tom opaco.

### Não canonizado (defeitos do build)
Não viram regra para telas futuras: hex fixos `#f9fafb` do seletor de datas (flatpickr, faixa de intervalo e campo de hora, claros demais no escuro); `rounded-full` e `rounded-lg` das regras de bibliotecas de terceiros (Swiper, ApexCharts); escalas herdadas sem uso (`orange`, `theme-pink`, `theme-purple`); e subtítulo em Label sob o h1 do cabeçalho de página (aparece só se tiver até 48 caracteres), que repete a função de rótulo do eyebrow e não deve ser estendido a novas superfícies.
