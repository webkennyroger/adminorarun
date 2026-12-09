<div class="space-y-6">
    <x-admin.page-header title="Usuários" :breadcrumbs="[['label' => 'Painel', 'href' => route('dashboard')], ['label' => 'Usuários']]">
        <x-slot:actions>
            <x-ui.button wire:click="create" icon="plus">Novo usuário</x-ui.button>
        </x-slot:actions>
    </x-admin.page-header>

    @php
        $tabs = ['' => 'Todos', 'premium' => 'Assinantes', 'free' => 'Gratuitos', 'inactive' => 'Inativos'];
        $selectedCount = $this->selectedCount();
    @endphp

    <x-admin.stat-tiles :tiles="[
        ['label' => 'Usuários', 'value' => $counts['all']],
        ['label' => 'Assinantes', 'value' => $counts['premium']],
        ['label' => 'Gratuitos', 'value' => $counts['free']],
        ['label' => 'Inativos', 'value' => $counts['inactive']],
    ]" />

    <div class="space-y-4">
        <x-admin.filter-tabs action="setStatus" :active="$status" :tabs="$tabs" />

        <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
            <x-ui.search wire:model.live.debounce.300ms="search" placeholder="Buscar por nome ou e-mail…" label="Buscar usuários" />
            <div class="w-full sm:w-32">
                <x-ui.select wire:model.live="perPage" :placeholder="false" aria-label="Itens por página">
                    <option value="5">5</option>
                    <option value="10">10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                    <option value="-1">Todos</option>
                </x-ui.select>
            </div>
        </div>

        <x-admin.bulk-bar :count="$selectedCount" :total="$users->total()" :all="$allMatching" noun="usuários" />

        <x-ui.data-table>
            <x-slot:header>
                <th class="admin-col-check">
                    <x-ui.table-checkbox header :checked="$selectAll" wire:click="toggleSelectAll" aria-label="Selecionar todos da página" />
                </th>
                <th>Usuário</th>
                <th>Plano</th>
                <th>Telefone</th>
                <th>Cidade</th>
                <th>Cadastro</th>
                <th>Ativo</th>
                <th class="admin-col-actions">Ações</th>
            </x-slot:header>

            @forelse ($users as $user)
                @php $isActive = ($user->profile?->status ?? 'active') === 'active'; @endphp
                <tr wire:key="user-{{ $user->id }}">
                    <td class="admin-col-check">
                        <x-ui.table-checkbox wire:model.live="selected" value="{{ $user->id }}" aria-label="Selecionar {{ $user->name }}" />
                    </td>
                    <td>
                        <div class="flex min-w-0 items-center gap-3">
                            <x-ui.avatar :src="$user->image_url" :name="$user->name" size="sm" />
                            <div class="min-w-0">
                                <a href="{{ route('users.show', $user->id) }}" class="block truncate font-semibold text-(--text-primary) hover:text-(--accent-blue)">{{ $user->name }}</a>
                                <span class="block truncate text-xs text-(--text-muted)">{{ $user->email }}</span>
                            </div>
                        </div>
                    </td>
                    <td>
                        @if (($user->profile?->plan ?? 'free') === 'free' || $user->profile?->plan === '')
                            <x-ui.badge variant="neutral">Gratuito</x-ui.badge>
                        @else
                            <x-ui.badge variant="primary">Assinante</x-ui.badge>
                        @endif
                    </td>
                    <td class="num whitespace-nowrap text-(--text-secondary)">{{ $user->profile?->phone ?: '—' }}</td>
                    <td class="whitespace-nowrap text-(--text-secondary)">
                        @if ($user->profile?->city)
                            {{ $user->profile->city }}{{ $user->profile->state ? ' / '.$user->profile->state : '' }}
                        @else
                            —
                        @endif
                    </td>
                    <td class="num whitespace-nowrap text-(--text-secondary)">{{ $user->created_at?->format('d/m/Y') }}</td>
                    <td class="w-24">
                        <x-ui.switch wire:click="toggleStatus({{ $user->id }})" :checked="$isActive" aria-label="{{ $isActive ? 'Desativar' : 'Ativar' }} {{ $user->name }}" />
                    </td>
                    <td class="admin-col-actions">
                        <div class="flex items-center justify-end gap-1.5">
                            <x-admin.row-button icon="eye" tip="Ver detalhes" :href="route('users.show', $user->id)" />
                            <x-admin.row-button icon="pencil-square" tip="Editar" wire:click="edit({{ $user->id }})" />
                            <x-admin.row-button icon="trash" tip="Excluir" tone="red"
                                data-confirm="Excluir o usuário {{ $user->name }}? Esta ação não pode ser desfeita."
                                @click="confirmAction($el.dataset.confirm, () => $wire.delete({{ $user->id }}))" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8">
                        <x-ui.empty-state title="Nenhum usuário encontrado" icon="users" description="Ajuste a busca ou o filtro." />
                    </td>
                </tr>
            @endforelse

            <x-slot:footer>
                <x-ui.pagination :paginator="$users" />
            </x-slot:footer>
        </x-ui.data-table>
    </div>

    <x-ui.modal name="user-form" maxWidth="2xl" icon="user"
        :title="$isEditMode ? 'Editar usuário' : 'Novo usuário'" :subtitle="$isEditMode ? $name : null"
        form="user-form" :submit="$isEditMode ? 'Salvar alterações' : 'Criar usuário'" target="store,update">
        <form wire:submit="{{ $isEditMode ? 'update' : 'store' }}" id="user-form" class="space-y-8" novalidate>
            <x-admin.form-section title="Dados pessoais">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <x-ui.input wire:model="name" type="text" label="Nome *" :error="$errors->first('name')" />
                    <x-ui.input wire:model="email" type="email" label="E-mail *" :error="$errors->first('email')" />
                    <x-ui.input wire:model="password" type="password"
                        :label="$isEditMode ? 'Senha (vazio mantém a atual)' : 'Senha *'"
                        :error="$errors->first('password')" />
                    <x-ui.input wire:model="phone" type="text" label="Telefone" :error="$errors->first('phone')" />
                    <x-ui.input wire:model="city" type="text" label="Cidade" :error="$errors->first('city')" />
                    <x-ui.input wire:model="state" type="text" label="Estado" :error="$errors->first('state')" />
                </div>
            </x-admin.form-section>

            @if (auth()->user()->isSuperAdmin())
                <x-admin.form-section title="Acesso">
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <x-ui.select wire:model="role" label="Função" :placeholder="false" :error="$errors->first('role')">
                            <option value="user">Usuário</option>
                            <option value="manager">Gerente</option>
                            <option value="admin">Administrador</option>
                        </x-ui.select>
                        <x-ui.select wire:model="plan" label="Plano" :placeholder="false" :error="$errors->first('plan')">
                            <option value="free">Gratuito</option>
                            <option value="monthly">Mensal</option>
                            <option value="annual">Anual</option>
                        </x-ui.select>
                    </div>
                </x-admin.form-section>
            @endif

            <x-admin.form-section title="Foto de perfil">
                <x-ui.file-upload model="image" remove-model="removePhoto" :file="$image" :current="$currentImage" :removed="$removePhoto"
                    accept="image/*" hint="JPG ou PNG, até 1 MB." :error="$errors->first('image')" />
            </x-admin.form-section>

            <x-admin.form-section title="Redes sociais">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <x-ui.input wire:model="instagram" type="text" label="Instagram" placeholder="https://instagram.com/…" :error="$errors->first('instagram')" />
                    <x-ui.input wire:model="facebook" type="text" label="Facebook" placeholder="https://facebook.com/…" :error="$errors->first('facebook')" />
                    <x-ui.input wire:model="x" type="text" label="X (Twitter)" placeholder="https://x.com/…" :error="$errors->first('x')" />
                    <x-ui.input wire:model="youtube" type="text" label="YouTube" placeholder="https://youtube.com/…" :error="$errors->first('youtube')" />
                    <x-ui.input wire:model="mere" type="text" label="Link extra" :error="$errors->first('mere')" />
                </div>
            </x-admin.form-section>
        </form>
    </x-ui.modal>
</div>
