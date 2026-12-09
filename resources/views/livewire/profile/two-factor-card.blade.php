<div class="w-full">
    @if ($twoFactorEnabled)
        <div class="space-y-5">
            <div class="space-y-2">
                <x-ui.badge variant="success" dot>2FA ativado</x-ui.badge>
                <p class="text-[13px] text-(--text-secondary)">
                    Será pedido um código durante o login.
                </p>
            </div>

            <livewire:profile.two-factor.recovery-codes :$requiresConfirmation/>

            <x-ui.button variant="danger" icon="shield-exclamation" type="button" wire:click="disable">
                Desativar 2FA
            </x-ui.button>
        </div>
    @else
        <div class="space-y-5">
            <div class="space-y-2">
                <x-ui.badge variant="danger" dot>2FA desativado</x-ui.badge>
                <p class="text-[13px] text-(--text-secondary)">
                    O código vem de um aplicativo autenticador no seu telefone.
                </p>
            </div>

            <x-ui.button icon="shield-check" type="button" wire:click="enable">
                Ativar 2FA
            </x-ui.button>
        </div>
    @endif

    @if ($showSetup)
        <div class="fixed inset-0 z-[70] flex items-center justify-center p-4" style="background-color: var(--bg-overlay);" wire:click.self="closeSetup" role="dialog" aria-modal="true" aria-label="Configurar 2FA">
            <div class="chamfer-alt relative w-full max-w-md p-6" style="--c: 12px; --chamfer-bg: var(--bg-panel); --chamfer-border: var(--border-strong); filter: drop-shadow(0 18px 24px rgba(21, 22, 26, 0.22));">
                <button type="button" @click="$wire.closeSetup()" class="absolute right-4 top-4 p-1.5 text-(--text-secondary) transition-colors hover:text-(--text-primary)" aria-label="Fechar">
                    <x-ui.icon name="x-mark" class="size-5" />
                </button>

                <div class="space-y-5">
                    <div>
                        <h3 class="font-display text-lg uppercase leading-tight">
                            {{ $showVerificationStep ? 'Verificar código' : 'Configurar 2FA' }}
                        </h3>
                        <p class="label-caps mt-1 !text-[10px] text-(--text-muted)">
                            {{ $showVerificationStep ? 'Código de 6 dígitos do aplicativo' : 'Escaneie o QR code ou digite a chave' }}
                        </p>
                    </div>

                    @if ($showVerificationStep)
                        <div class="space-y-4">
                            <x-ui.otp-input wire:model="code" :length="6" :error="$errors->first('code')" />

                            <div class="flex gap-3">
                                <x-ui.button variant="secondary" type="button" class="flex-1" wire:click="resetVerification">Voltar</x-ui.button>
                                <x-ui.button type="button" class="flex-1" wire:click="confirmTwoFactor">Confirmar</x-ui.button>
                            </div>
                        </div>
                    @else
                        @error('setupData')
                            <x-ui.alert variant="danger">{{ $message }}</x-ui.alert>
                        @enderror

                        <div class="flex justify-center">
                            <div class="chamfer-sm flex aspect-square w-56 items-center justify-center p-3" style="--chamfer-bg: #ffffff;">
                                @if ($qrCodeSvg)
                                    <div class="w-full text-black [&>svg]:size-full">{!! $qrCodeSvg !!}</div>
                                @else
                                    <span class="label-caps animate-pulse text-neutral-500">Carregando…</span>
                                @endif
                            </div>
                        </div>

                        <p class="label-caps flex items-center gap-3 !text-[10px] text-(--text-muted)">
                            <span class="h-px flex-1 bg-(--border-color)" aria-hidden="true"></span>
                            ou digite a chave
                            <span class="h-px flex-1 bg-(--border-color)" aria-hidden="true"></span>
                        </p>

                        <div class="flex items-stretch border border-(--border-input) bg-(--bg-input)">
                            <input type="text" readonly value="{{ $manualSetupKey }}" aria-label="Chave de configuração"
                                class="num w-full bg-transparent p-3 text-[13px] text-(--text-primary) outline-none" />
                            <button type="button" onclick="navigator.clipboard.writeText(@js($manualSetupKey))"
                                class="border-l border-(--border-input) px-3 text-(--text-secondary) transition-colors hover:bg-(--bg-hover) hover:text-(--text-primary)" aria-label="Copiar chave">
                                <x-ui.icon name="document-duplicate" class="size-4" />
                            </button>
                        </div>

                        <x-ui.button type="button" class="w-full" wire:click="showVerificationIfNecessary">Continuar</x-ui.button>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
