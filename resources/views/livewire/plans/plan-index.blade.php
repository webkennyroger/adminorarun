<div class="space-y-4">
    <x-admin.page-header title="Planos"
        :breadcrumbs="[['label' => 'Painel', 'href' => route('dashboard')], ['label' => 'Planos']]">
        <x-slot:actions>
            <x-ui.button wire:click="create" icon="plus">Novo plano</x-ui.button>
        </x-slot:actions>
    </x-admin.page-header>

    <x-ui.data-table>
        <x-slot:header>
            <th>Nome</th>
            <th class="text-right">Preço</th>
            <th class="hidden sm:table-cell">Período</th>
            <th class="hidden md:table-cell">Stripe ID</th>
            <th>Status</th>
            <th class="admin-col-actions">Ações</th>
        </x-slot:header>

        @forelse ($plans as $plan)
            <tr wire:key="plan-{{ $plan->id }}">
                <td>
                    <button type="button" wire:click="edit({{ $plan->id }})" class="text-left font-semibold text-(--text-primary) hover:underline">{{ $plan->name }}</button>
                </td>
                <td class="num whitespace-nowrap text-right font-semibold text-(--accent-blue)">{{ $plan->formatted_price }}</td>
                <td class="hidden text-(--text-secondary) sm:table-cell">{{ $plan->billing_period === 'yearly' ? 'Anual' : 'Mensal' }}</td>
                <td class="num hidden text-xs text-(--text-secondary) md:table-cell">{{ $plan->stripe_plan_id }}</td>
                <td>
                    @if ($plan->is_active)
                        <x-ui.badge variant="success" dot>Ativo</x-ui.badge>
                    @else
                        <x-ui.badge variant="danger" dot>Inativo</x-ui.badge>
                    @endif
                </td>
                <td class="admin-col-actions">
                    <div class="flex flex-col items-end gap-1.5 sm:flex-row sm:justify-end">
                        <x-admin.row-button icon="pencil-square" tip="Editar" wire:click="edit({{ $plan->id }})" />
                        <x-admin.row-button icon="trash" tip="Excluir" tone="red"
                            @click="confirmAction({{ \Illuminate\Support\Js::from('Excluir o plano '.$plan->name.'? Esta ação não pode ser desfeita.') }}, () => $wire.delete({{ $plan->id }}))" />
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6">
                    <x-ui.empty-state title="Nenhum plano" icon="credit-card" description="Cadastre o primeiro plano." />
                </td>
            </tr>
        @endforelse
    </x-ui.data-table>

    {{-- Criar / editar --}}
    <x-ui.modal name="plan-form" maxWidth="lg" icon="credit-card" :title="$isEditMode ? 'Editar plano' : 'Novo plano'"
        :subtitle="$isEditMode ? $name : 'Assinatura no Stripe'" form="plan-form" target="store,update">
        <form wire:submit="$wire.isEditMode ? $wire.update() : $wire.store()" id="plan-form" class="space-y-6" novalidate>
            <x-admin.form-section title="Plano">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <x-ui.input label="Nome do plano" wire:model="name" :error="$errors->first('name')" />
                    </div>
                    <x-ui.input label="Preço (em centavos)" type="number" wire:model="price" :error="$errors->first('price')" />
                    <x-ui.select label="Período de cobrança" wire:model="billing_period" :placeholder="null" :error="$errors->first('billing_period')">
                        <option value="monthly">Mensal</option>
                        <option value="yearly">Anual</option>
                    </x-ui.select>
                    <div class="sm:col-span-2">
                        <x-ui.input label="Stripe ID do plano" wire:model="stripe_plan_id" :error="$errors->first('stripe_plan_id')" />
                    </div>
                </div>
            </x-admin.form-section>

            <x-admin.form-section title="Funcionalidades">
                <x-ui.textarea wire:model="features" rows="3" hint="Separe os itens por vírgula." :error="$errors->first('features')" />
            </x-admin.form-section>

            <div class="chamfer p-4">
                <x-ui.switch label="Plano ativo" description="Disponível para assinatura." wire:model="is_active" />
            </div>
        </form>
    </x-ui.modal>
</div>
