<section class="w-full">
    <x-ui.card title="Segurança">
        <x-slot:header>
            <div class="flex items-center gap-2">
                <x-ui.button variant="ghost" size="xs" icon="lock-closed" type="button" @click="$dispatch('open-modal', 'password')">Editar senha</x-ui.button>
                <x-ui.button variant="ghost" size="xs" icon="shield-check" type="button" @click="$dispatch('open-modal', 'twofactor')">2FA</x-ui.button>
            </div>
        </x-slot:header>

        <dl class="grid grid-cols-1 gap-x-8 gap-y-5 sm:grid-cols-2">
            <div>
                <dt class="label-caps !text-[10px] text-(--text-muted)">Senha</dt>
                <dd class="num mt-1.5 text-[13px] text-(--text-primary)">********</dd>
            </div>

            <div>
                <dt class="label-caps !text-[10px] text-(--text-muted)">Autenticação de dois fatores</dt>
                <dd class="mt-1.5">
                    @if ($twoFactorEnabled)
                        <x-ui.badge variant="success" dot>Ativado</x-ui.badge>
                    @else
                        <x-ui.badge variant="danger" dot>Desativado</x-ui.badge>
                    @endif
                </dd>
            </div>
        </dl>
    </x-ui.card>

    <x-ui.modal name="password" maxWidth="lg" icon="lock-closed" title="Alterar senha" form="password-form" submit="Salvar alterações" target="updatePassword">
        <form wire:submit="updatePassword" id="password-form" class="space-y-5" novalidate>
            <x-ui.input wire:model="current_password" id="current_password" type="password" required autocomplete="current-password"
                :label="__('Current password')" :error="$errors->first('current_password')" />
            <x-ui.input wire:model="password" id="password" type="password" required autocomplete="new-password"
                :label="__('New password')" :error="$errors->first('password')" />
            <x-ui.input wire:model="password_confirmation" id="password_confirmation" type="password" required autocomplete="new-password"
                :label="__('Confirm Password')" :error="$errors->first('password_confirmation')" />
        </form>
    </x-ui.modal>

    <x-ui.modal name="twofactor" maxWidth="lg" icon="shield-check" title="Autenticação de dois fatores">
        <livewire:profile.two-factor-card />
    </x-ui.modal>
</section>
