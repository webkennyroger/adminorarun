<?php

use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;
use Livewire\Attributes\Locked;
use Livewire\Volt\Component;

new class extends Component {
    #[Locked]
    public array $recoveryCodes = [];

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->loadRecoveryCodes();
    }

    /**
     * Generate new recovery codes for the user.
     */
    public function regenerateRecoveryCodes(GenerateNewRecoveryCodes $generateNewRecoveryCodes): void
    {
        $generateNewRecoveryCodes(auth()->user());

        $this->loadRecoveryCodes();
    }

    /**
     * Load the recovery codes for the user.
     */
    private function loadRecoveryCodes(): void
    {
        $user = auth()->user();

        if ($user->hasEnabledTwoFactorAuthentication() && $user->two_factor_recovery_codes) {
            try {
                $this->recoveryCodes = json_decode(decrypt($user->two_factor_recovery_codes), true);
            } catch (Exception) {
                $this->addError('recoveryCodes', 'Failed to load recovery codes');

                $this->recoveryCodes = [];
            }
        }
    }
}; ?>

<div class="chamfer space-y-4 p-5" wire:cloak x-data="{ showRecoveryCodes: false }">
    <div class="space-y-1.5">
        <h3 class="label-caps flex items-center gap-2 text-(--text-primary)">
            <x-ui.icon name="lock-closed" class="size-4 text-(--accent-blue)" />
            {{ __('2FA Recovery Codes') }}
        </h3>
        <p class="text-xs text-(--text-muted)">
            {{ __('Recovery codes let you regain access if you lose your 2FA device. Store them in a secure password manager.') }}
        </p>
    </div>

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
        <x-ui.button variant="secondary" size="sm" icon="eye" type="button" x-show="!showRecoveryCodes"
            @click="showRecoveryCodes = true" aria-expanded="false" aria-controls="recovery-codes-section">
            {{ __('View Recovery Codes') }}
        </x-ui.button>

        <x-ui.button variant="secondary" size="sm" icon="eye-slash" type="button" x-show="showRecoveryCodes" x-cloak
            @click="showRecoveryCodes = false" aria-expanded="true" aria-controls="recovery-codes-section">
            {{ __('Hide Recovery Codes') }}
        </x-ui.button>

        @if (filled($recoveryCodes))
            <x-ui.button variant="ghost" size="sm" icon="arrow-path" type="button" x-show="showRecoveryCodes" x-cloak
                wire:click="regenerateRecoveryCodes">
                {{ __('Regenerate Codes') }}
            </x-ui.button>
        @endif
    </div>

    <div x-show="showRecoveryCodes" x-cloak x-transition id="recovery-codes-section" class="space-y-3"
        x-bind:aria-hidden="!showRecoveryCodes">
        @error('recoveryCodes')
            <x-ui.alert variant="danger">{{ $message }}</x-ui.alert>
        @enderror

        @if (filled($recoveryCodes))
            <div class="num grid gap-1 border border-(--border-color) bg-(--bg-input) p-4 text-[13px] text-(--text-primary) sm:grid-cols-2" role="list" aria-label="Recovery codes">
                @foreach ($recoveryCodes as $code)
                    <div role="listitem" class="select-text" wire:loading.class="opacity-50 animate-pulse">{{ $code }}</div>
                @endforeach
            </div>
            <p class="text-xs text-(--text-muted)">
                {{ __('Each recovery code can be used once to access your account and will be removed after use. If you need more, click Regenerate Codes above.') }}
            </p>
        @endif
    </div>
</div>
