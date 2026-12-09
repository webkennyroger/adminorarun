<?php

use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Validate;
use Livewire\Volt\Component;
use Symfony\Component\HttpFoundation\Response;

new class extends Component {
    #[Locked]
    public bool $twoFactorEnabled;

    #[Locked]
    public bool $requiresConfirmation;

    #[Locked]
    public string $qrCodeSvg = '';

    #[Locked]
    public string $manualSetupKey = '';

    public bool $showModal = false;

    public bool $showVerificationStep = false;

    #[Validate('required|string|size:6', onUpdate: false)]
    public string $code = '';

    /**
     * Mount the component.
     */
    public function mount(DisableTwoFactorAuthentication $disableTwoFactorAuthentication): void
    {
        abort_unless(Features::enabled(Features::twoFactorAuthentication()), Response::HTTP_FORBIDDEN);

        if (Fortify::confirmsTwoFactorAuthentication() && is_null(auth()->user()->two_factor_confirmed_at)) {
            $disableTwoFactorAuthentication(auth()->user());
        }

        $this->twoFactorEnabled = auth()->user()->hasEnabledTwoFactorAuthentication();
        $this->requiresConfirmation = Features::optionEnabled(Features::twoFactorAuthentication(), 'confirm');
    }

    /**
     * Enable two-factor authentication for the user.
     */
    public function enable(EnableTwoFactorAuthentication $enableTwoFactorAuthentication): void
    {
        $enableTwoFactorAuthentication(auth()->user());

        if (! $this->requiresConfirmation) {
            $this->twoFactorEnabled = auth()->user()->hasEnabledTwoFactorAuthentication();
        }

        $this->loadSetupData();

        $this->showModal = true;

        $this->dispatch('open-modal', 'two-factor-setup');
    }

    /**
     * Load the two-factor authentication setup data for the user.
     */
    private function loadSetupData(): void
    {
        $user = auth()->user();

        try {
            $this->qrCodeSvg = $user?->twoFactorQrCodeSvg();
            $this->manualSetupKey = decrypt($user->two_factor_secret);
        } catch (Exception) {
            $this->addError('setupData', 'Failed to fetch setup data.');

            $this->reset('qrCodeSvg', 'manualSetupKey');
        }
    }

    /**
     * Show the two-factor verification step if necessary.
     */
    public function showVerificationIfNecessary(): void
    {
        if ($this->requiresConfirmation) {
            $this->showVerificationStep = true;

            $this->resetErrorBag();

            return;
        }

        $this->closeModal();
    }

    /**
     * Confirm two-factor authentication for the user.
     */
    public function confirmTwoFactor(ConfirmTwoFactorAuthentication $confirmTwoFactorAuthentication): void
    {
        $this->validate();

        $confirmTwoFactorAuthentication(auth()->user(), $this->code);

        $this->closeModal();

        $this->twoFactorEnabled = true;
    }

    /**
     * Reset two-factor verification state.
     */
    public function resetVerification(): void
    {
        $this->reset('code', 'showVerificationStep');

        $this->resetErrorBag();
    }

    /**
     * Disable two-factor authentication for the user.
     */
    public function disable(DisableTwoFactorAuthentication $disableTwoFactorAuthentication): void
    {
        $disableTwoFactorAuthentication(auth()->user());

        $this->twoFactorEnabled = false;
    }

    /**
     * Close the two-factor authentication modal.
     */
    public function closeModal(): void
    {
        $this->reset(
            'code',
            'manualSetupKey',
            'qrCodeSvg',
            'showModal',
            'showVerificationStep',
        );

        $this->resetErrorBag();

        $this->dispatch('close-modal', 'two-factor-setup');

        if (! $this->requiresConfirmation) {
            $this->twoFactorEnabled = auth()->user()->hasEnabledTwoFactorAuthentication();
        }
    }

    /**
     * Get the current modal configuration state.
     */
    public function getModalConfigProperty(): array
    {
        if ($this->twoFactorEnabled) {
            return [
                'title' => __('Two-Factor Authentication Enabled'),
                'description' => __('Two-factor authentication is now enabled. Scan the QR code or enter the setup key in your authenticator app.'),
                'buttonText' => __('Close'),
            ];
        }

        if ($this->showVerificationStep) {
            return [
                'title' => __('Verify Authentication Code'),
                'description' => __('Enter the 6-digit code from your authenticator app.'),
                'buttonText' => __('Continue'),
            ];
        }

        return [
            'title' => __('Enable Two-Factor Authentication'),
            'description' => __('To finish enabling two-factor authentication, scan the QR code or enter the setup key in your authenticator app.'),
            'buttonText' => __('Continue'),
        ];
    }
} ?>

<section class="w-full">
    <x-ui.card :title="__('Two Factor Authentication')" class="mx-auto max-w-xl">
        <div class="space-y-5 text-[13px]" wire:cloak>
            @if ($twoFactorEnabled)
                <x-ui.badge variant="success" dot>{{ __('Enabled') }}</x-ui.badge>

                <p class="text-(--text-secondary)">
                    {{ __('With two-factor authentication enabled, you will be prompted for a secure, random pin during login, which you can retrieve from the TOTP-supported application on your phone.') }}
                </p>

                <livewire:profile.two-factor.recovery-codes :$requiresConfirmation/>

                <x-ui.button variant="danger" icon="shield-exclamation" type="button" wire:click="disable">
                    {{ __('Disable 2FA') }}
                </x-ui.button>
            @else
                <x-ui.badge variant="danger" dot>{{ __('Disabled') }}</x-ui.badge>

                <p class="text-(--text-secondary)">
                    {{ __('When you enable two-factor authentication, you will be prompted for a secure pin during login. This pin can be retrieved from a TOTP-supported application on your phone.') }}
                </p>

                <x-ui.button icon="shield-check" type="button" wire:click="enable">
                    {{ __('Enable 2FA') }}
                </x-ui.button>
            @endif
        </div>
    </x-ui.card>

    <x-ui.modal name="two-factor-setup" maxWidth="md" icon="qr-code" :title="$this->modalConfig['title']">
        {{-- Esc, clique no fundo e o X fecham só no navegador: avisa o servidor para zerar o estado. --}}
        <div x-init="$watch('open', (isOpen) => { if (! isOpen && $wire.showModal) $wire.closeModal(); })" class="space-y-5">
            <p class="text-[13px] text-(--text-secondary)">{{ $this->modalConfig['description'] }}</p>

            @if ($showVerificationStep)
                <div class="space-y-5">
                    <x-ui.otp-input wire:model="code" :length="6" :error="$errors->first('code')" />

                    <div class="flex items-center gap-3">
                        <x-ui.button variant="secondary" type="button" class="flex-1" wire:click="resetVerification">
                            {{ __('Back') }}
                        </x-ui.button>

                        <x-ui.button type="button" class="flex-1" wire:click="confirmTwoFactor" x-bind:disabled="$wire.code.length < 6">
                            {{ __('Confirm') }}
                        </x-ui.button>
                    </div>
                </div>
            @else
                @error('setupData')
                    <x-ui.alert variant="danger">{{ $message }}</x-ui.alert>
                @enderror

                <div class="flex justify-center">
                    <div class="chamfer-sm relative flex aspect-square w-60 items-center justify-center p-3" style="--chamfer-bg: #ffffff;">
                        @empty($qrCodeSvg)
                            <span class="label-caps animate-pulse text-neutral-500">Carregando…</span>
                        @else
                            <div class="w-full text-black [&>svg]:size-full">{!! $qrCodeSvg !!}</div>
                        @endempty
                    </div>
                </div>

                <x-ui.button type="button" class="w-full" :disabled="$errors->has('setupData')" wire:click="showVerificationIfNecessary">
                    {{ $this->modalConfig['buttonText'] }}
                </x-ui.button>

                <div class="space-y-3">
                    <p class="label-caps flex items-center gap-3 !text-[10px] text-(--text-muted)">
                        <span class="h-px flex-1 bg-(--border-color)" aria-hidden="true"></span>
                        {{ __('or, enter the code manually') }}
                        <span class="h-px flex-1 bg-(--border-color)" aria-hidden="true"></span>
                    </p>

                    <div class="flex items-stretch border border-(--border-input) bg-(--bg-input)"
                        x-data="{
                            copied: false,
                            async copy() {
                                try {
                                    await navigator.clipboard.writeText(@js($manualSetupKey));
                                    this.copied = true;
                                    setTimeout(() => this.copied = false, 1500);
                                } catch (e) {
                                    console.warn('Could not copy to clipboard');
                                }
                            }
                        }">
                        @empty($manualSetupKey)
                            <p class="label-caps w-full animate-pulse p-3 text-(--text-muted)">Carregando…</p>
                        @else
                            <input type="text" readonly value="{{ $manualSetupKey }}" aria-label="Chave de configuração"
                                class="num w-full bg-transparent p-3 text-[13px] text-(--text-primary) outline-none" />

                            <button type="button" @click="copy()" class="border-l border-(--border-input) px-3 text-(--text-secondary) transition-colors hover:bg-(--bg-hover) hover:text-(--text-primary)" aria-label="Copiar chave">
                                <x-ui.icon name="document-duplicate" class="size-4" x-show="!copied" />
                                <x-ui.icon name="check" class="size-4 text-(--c-success-ink)" x-show="copied" x-cloak />
                            </button>
                        @endempty
                    </div>
                </div>
            @endif
        </div>
    </x-ui.modal>
</section>
