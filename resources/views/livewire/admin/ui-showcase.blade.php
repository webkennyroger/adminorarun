{{-- Vitrine dos componentes do painel. Troque claro/escuro no botão do cabeçalho para ver os dois temas. --}}
<div class="space-y-10">
    <x-admin.page-header title="Componentes" subtitle="Vitrine"
        :breadcrumbs="[['label' => 'Painel', 'href' => route('dashboard')], ['label' => 'Componentes']]">
        <x-slot:actions>
            <x-ui.button icon="plus" @click="$dispatch('open-modal', 'demo-modal')">Abrir modal</x-ui.button>
        </x-slot:actions>
    </x-admin.page-header>

    {{-- Cores e tipografia --}}
    <section class="space-y-4" aria-labelledby="sec-base">
        <h2 id="sec-base" class="label-caps text-(--text-secondary)">Base: cores e tipografia</h2>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
            @foreach ([
                ['Ouro', 'var(--accent-gold)'], ['Azul', 'var(--accent-blue)'], ['Sucesso', 'var(--c-success)'],
                ['Aviso', 'var(--c-warning)'], ['Perigo', 'var(--c-danger)'], ['Filete', 'var(--border-strong)'],
            ] as [$name, $color])
                <div class="chamfer-sm p-3">
                    <div class="h-10" style="background: {{ $color }};"></div>
                    <p class="label-caps mt-2 text-[10px] text-(--text-muted)">{{ $name }}</p>
                </div>
            @endforeach
        </div>
        <x-ui.card>
            <p class="font-display text-4xl text-(--text-primary)">Título em Chakra Petch</p>
            <p class="mt-2 text-sm text-(--text-primary)">Corpo em JetBrains Mono, 13 a 14px: <span class="num">1.234,56 &middot; 0123456789</span></p>
            <p class="label-caps mt-2 text-(--text-muted)">Rótulo em caixa alta</p>
            <p class="mt-2 text-xs text-(--text-secondary)">Texto secundário e <a href="#" class="text-(--accent-blue) underline-offset-2 hover:underline">link</a>.</p>
        </x-ui.card>
    </section>

    {{-- Botões --}}
    <section class="space-y-4" aria-labelledby="sec-btn">
        <h2 id="sec-btn" class="label-caps text-(--text-secondary)">Botões</h2>
        <x-ui.card><div class="space-y-5">
            <div class="flex flex-wrap items-center gap-3">
                <x-ui.button>Primário</x-ui.button>
                <x-ui.button variant="secondary">Secundário</x-ui.button>
                <x-ui.button variant="ghost">Terciário</x-ui.button>
                <x-ui.button variant="danger">Perigo</x-ui.button>
                <x-ui.button variant="link">Link</x-ui.button>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <x-ui.button size="xs">XS</x-ui.button>
                <x-ui.button size="sm">SM</x-ui.button>
                <x-ui.button>MD</x-ui.button>
                <x-ui.button size="lg">LG</x-ui.button>
                <x-ui.button icon="plus">Com ícone</x-ui.button>
                <x-ui.button icon="arrow-right" iconPosition="right" variant="secondary">Ícone à direita</x-ui.button>
                <x-ui.button icon="trash" :iconOnly="true" variant="secondary" aria-label="Excluir" />
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <x-ui.button :disabled="true">Desabilitado</x-ui.button>
                <x-ui.button variant="secondary" :disabled="true">Desabilitado</x-ui.button>
                <x-ui.button :loading="true">Carregando</x-ui.button>
                <x-ui.button href="#sec-btn" variant="secondary">Como link</x-ui.button>
            </div>
        </div></x-ui.card>
    </section>

    {{-- Badges, alertas --}}
    <section class="space-y-4" aria-labelledby="sec-badge">
        <h2 id="sec-badge" class="label-caps text-(--text-secondary)">Badges e alertas</h2>
        <x-ui.card><div class="space-y-5">
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.badge>Padrão</x-ui.badge>
                <x-ui.badge variant="neutral">Neutro</x-ui.badge>
                <x-ui.badge variant="primary">Ouro</x-ui.badge>
                <x-ui.badge variant="info">Info</x-ui.badge>
                <x-ui.badge variant="success" dot>Ativo</x-ui.badge>
                <x-ui.badge variant="warning" dot>Pendente</x-ui.badge>
                <x-ui.badge variant="danger" dot>Bloqueado</x-ui.badge>
                <x-ui.badge size="xs" variant="info">XS</x-ui.badge>
                <x-ui.badge size="sm" variant="success">SM</x-ui.badge>
            </div>
            <div class="grid gap-3 md:grid-cols-2">
                <x-ui.alert variant="info" title="Informação">Mensagem curta de apoio.</x-ui.alert>
                <x-ui.alert variant="success" dismissible>Salvo com sucesso.</x-ui.alert>
                <x-ui.alert variant="warning" title="Atenção">Confira os dados antes de continuar.</x-ui.alert>
                <x-ui.alert variant="danger" title="Não foi possível salvar">Verifique os campos.</x-ui.alert>
            </div>
        </div></x-ui.card>
    </section>

    {{-- Cartões e métricas --}}
    <section class="space-y-4" aria-labelledby="sec-card">
        <h2 id="sec-card" class="label-caps text-(--text-secondary)">Cartões, status e métricas</h2>
        <x-admin.stat-tiles title="Status do sistema" status="ok" status-label="Pronto" note="Tudo normal" :tiles="[
            ['label' => 'Usuários', 'value' => 1284, 'sub' => '12 novos hoje'],
            ['label' => 'Desafios', 'value' => 12, 'sub' => 'ativos agora'],
            ['label' => 'Denúncias', 'value' => 3, 'sub' => 'pendentes'],
            ['label' => 'Receita', 'value' => 125000, 'kind' => 'money'],
        ]" />
        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            <x-ui.card title="Cartão padrão">Conteúdo do cartão.</x-ui.card>
            <x-ui.card title="Tom azul" tone="blue" shape="alt">Cartão com fundo azul claro.</x-ui.card>
            <x-ui.card title="Tom ouro" tone="gold" shape="all">Cartão com fundo ouro claro.</x-ui.card>
        </div>
        <div class="grid gap-4 lg:grid-cols-3">
            <x-admin.metric-card label="Usuários" :count="214" :values="[3, 5, 2, 8, 6, 9, 12]" :changePercent="12.5" period="7 dias" hint="12 novos esta semana" />
            <x-admin.metric-card label="Receita" :count="1250000" kind="money" :values="[10, 14, 9, 20, 18, 26, 30]" :changePercent="-4.2" period="7 dias" color="var(--accent-gold)" />
            <x-admin.metric-card label="Sem dados" :count="0" :values="[0, 0, 0, 0, 0, 0, 0]" period="7 dias" />
        </div>
    </section>

    {{-- Campos --}}
    <section class="space-y-4" aria-labelledby="sec-form">
        <h2 id="sec-form" class="label-caps text-(--text-secondary)">Campos de formulário</h2>
        <x-ui.card>
            <div class="space-y-8">
                <x-admin.form-section title="Texto e seleção">
                    <div class="grid gap-4 md:grid-cols-2">
                        <x-ui.input label="Nome" placeholder="Nome completo" hint="Aparece no perfil" />
                        <x-ui.input label="E-mail" type="email" icon="envelope" value="orarunbr@gmail.com" />
                        <x-ui.input label="Senha" type="password" value="123456789" />
                        <x-ui.input label="Com erro" value="valor inválido" error="Este campo é obrigatório." />
                        <x-ui.input label="Desabilitado" value="somente leitura" disabled />
                        <x-ui.select label="Status" placeholder="Todos">
                            <option value="active">Ativo</option>
                            <option value="inactive">Inativo</option>
                        </x-ui.select>
                        <x-ui.date-picker label="Data" wire:model="date" />
                        <x-ui.field label="Campo genérico" badge="opcional"><input type="text" class="field-control w-full" placeholder="Controle livre"></x-ui.field>
                    </div>
                    <div class="mt-4"><x-ui.textarea label="Texto técnico" rows="3" hint="Só para dado técnico" /></div>
                </x-admin.form-section>

                <x-admin.form-section title="Escolhas">
                    <div class="grid gap-6 md:grid-cols-3">
                        <div class="space-y-3">
                            <x-ui.checkbox label="Caixa de seleção" description="Apoio curto" :checked="true" />
                            <x-ui.checkbox label="Desmarcada" />
                            <x-ui.checkbox label="Com erro" error="Obrigatório" />
                        </div>
                        <x-ui.radio-group label="Frequência">
                            <x-ui.radio label="Diário" value="daily" name="demo-radio" :checked="true" />
                            <x-ui.radio label="Semanal" value="weekly" name="demo-radio" description="Toda segunda" />
                        </x-ui.radio-group>
                        <div class="chamfer space-y-4 p-4">
                            <x-ui.switch label="Ativo" description="Aparece no app" :checked="true" />
                            <x-ui.switch label="Destaque" />
                        </div>
                    </div>
                </x-admin.form-section>

                <x-admin.form-section title="Arquivos e texto rico">
                    <div class="grid gap-6 md:grid-cols-2">
                        <x-ui.file-upload label="Capa" model="photo" :file="$photo" :current="$currentPhoto" :removed="$removePhoto" />
                        <x-admin.rich-field label="Descrição" model="description" :value="$description" height="120px" />
                    </div>
                </x-admin.form-section>
            </div>
        </x-ui.card>
    </section>

    {{-- Listagem --}}
    <section class="space-y-4" aria-labelledby="sec-list">
        <h2 id="sec-list" class="label-caps text-(--text-secondary)">Listagem: filtros, tabela e seleção</h2>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-admin.filter-tabs :tabs="['all' => 'Todos', 'active' => ['label' => 'Ativos', 'count' => 8], 'draft' => ['label' => 'Rascunhos', 'count' => 2]]" :active="$filter" action="setFilter" />
            <div class="w-full sm:w-72"><x-ui.search placeholder="Buscar por nome…" /></div>
        </div>
        <x-admin.bulk-bar :count="3" :total="57" :all="false" noun="desafios" />
        <x-ui.data-table>
            <x-slot:header>
                <th class="admin-col-check"><x-ui.table-checkbox header :checked="false" aria-label="Selecionar todos" /></th>
                <th>Nome</th><th>Status</th><th class="text-right">Participantes</th><th class="admin-col-actions">Ações</th>
            </x-slot:header>
            @foreach ([['Desafio de maio', 'success', 'Ativo', 1284, 'trophy'], ['Corrida de rua', 'warning', 'Rascunho', 0, 'bolt'], ['Ciclismo 100 km', 'danger', 'Encerrado', 87, 'flag']] as [$n, $v, $l, $c, $ic])
                <tr>
                    <td class="admin-col-check"><x-ui.table-checkbox value="{{ $loop->index }}" aria-label="Selecionar" /></td>
                    <td><div class="flex items-center gap-3"><x-admin.thumb :url="null" :icon="$ic" size="size-10" /><span class="font-semibold text-(--text-primary)">{{ $n }}</span></div></td>
                    <td><x-ui.badge :variant="$v" dot>{{ $l }}</x-ui.badge></td>
                    <td class="num text-right">{{ number_format($c, 0, ',', '.') }}</td>
                    <td class="admin-col-actions">
                        <div class="flex justify-end gap-1.5">
                            <x-admin.row-button icon="pencil-square" tip="Editar" />
                            <x-admin.row-button icon="eye" tip="Ver" tone="amber" />
                            <x-admin.row-button icon="trash" tip="Excluir" tone="red" @click="confirmAction('Excluir este item? Esta ação não pode ser desfeita.', () => window.showToast('success', 'Item excluído (demonstração).'))" />
                        </div>
                    </td>
                </tr>
            @endforeach
            <x-slot:footer><span class="num text-xs text-(--text-muted)">Mostrando 1 a 3 de 57</span></x-slot:footer>
        </x-ui.data-table>
        <x-ui.data-table>
            <x-slot:header><th>Nome</th><th>Status</th></x-slot:header>
            <tr><td colspan="2"><x-ui.empty-state title="Nenhum desafio" icon="trophy" description="Crie o primeiro." /></td></tr>
        </x-ui.data-table>
    </section>

    {{-- Navegação e feedback --}}
    <section class="space-y-4" aria-labelledby="sec-nav">
        <h2 id="sec-nav" class="label-caps text-(--text-secondary)">Navegação e feedback</h2>
        <x-ui.card><div class="space-y-6">
            <x-ui.breadcrumbs :items="[['label' => 'Painel', 'href' => route('dashboard')], ['label' => 'Catálogo', 'href' => '#'], ['label' => 'Componentes']]" />
            <x-ui.tabs :tabs="[['name' => 'dados', 'label' => 'Dados', 'icon' => 'user-circle', 'count' => 3], ['name' => 'log', 'label' => 'Histórico']]" active="dados">
                <x-slot:dados><p class="py-4 text-sm text-(--text-secondary)">Conteúdo da primeira aba.</p></x-slot:dados>
                <x-slot:log><p class="py-4 text-sm text-(--text-secondary)">Conteúdo da segunda aba.</p></x-slot:log>
            </x-ui.tabs>
            <div class="grid gap-4 md:grid-cols-2">
                <x-ui.progress :value="42" label="Meta" />
                <x-ui.progress :value="75" label="Ouro" variant="gold" size="lg" />
                <x-ui.progress :value="100" label="Concluída" variant="success" size="sm" />
                <x-ui.progress :value="18" label="Em risco" variant="danger" />
            </div>
            <div class="flex flex-wrap items-center gap-4">
                <x-ui.avatar name="Ana Souza" size="xs" />
                <x-ui.avatar name="Ana Souza" size="sm" status="online" />
                <x-ui.avatar name="Bruno Lima" />
                <x-ui.avatar name="Carla Dias" size="lg" status="busy" />
                <x-ui.avatar name="Diego Reis" size="xl" :circle="true" />
                <x-ui.tooltip text="Dica ao passar o mouse"><x-ui.button variant="secondary" size="sm">Tooltip</x-ui.button></x-ui.tooltip>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                @foreach (['success' => 'Sucesso', 'info' => 'Info', 'warning' => 'Aviso', 'error' => 'Erro'] as $type => $label)
                    <x-ui.button variant="secondary" size="sm" @click="window.showToast('{{ $type }}', 'Exemplo de aviso: {{ strtolower($label) }}.')">Toast {{ strtolower($label) }}</x-ui.button>
                @endforeach
                <x-ui.button variant="danger" size="sm" @click="confirmAction('Apagar este registro? Esta ação não pode ser desfeita.', () => window.showToast('success', 'Apagado (demonstração).'))">Confirmar exclusão</x-ui.button>
            </div>
        </div></x-ui.card>
    </section>

    <x-ui.modal name="demo-modal" maxWidth="2xl" icon="trophy" title="Novo desafio" subtitle="Exemplo de modal" form="demo-form" submit="Salvar">
        <form id="demo-form" class="space-y-6" @submit.prevent="$dispatch('close-modal', 'demo-modal'); window.showToast('success', 'Salvo (demonstração).')">
            <x-admin.form-section title="Dados">
                <div class="grid gap-4 md:grid-cols-2">
                    <x-ui.input label="Nome" placeholder="Nome do desafio" />
                    <x-ui.select label="Tipo" placeholder="Escolha"><option>Corrida</option><option>Ciclismo</option></x-ui.select>
                </div>
            </x-admin.form-section>
            <div class="chamfer p-4"><x-ui.switch label="Ativo" description="Aparece no app" :checked="true" /></div>
        </form>
    </x-ui.modal>
</div>
