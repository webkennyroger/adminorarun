<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Volt\Component;

new class extends Component {
    public string $current_password = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Update the password for the currently authenticated user.
     */
    public function updatePassword(): void
    {
        try {
            $validated = $this->validate([
                'current_password' => ['required', 'string', 'current_password'],
                'password' => ['required', 'string', Password::defaults(), 'confirmed'],
            ]);
        } catch (ValidationException $e) {
            $this->reset('current_password', 'password', 'password_confirmation');

            throw $e;
        }

        Auth::user()->update([
            'password' => $validated['password'],
        ]);

        $this->reset('current_password', 'password', 'password_confirmation');

        $this->dispatch('password-updated');
    }
}; ?>

<section class="w-full">
    <x-settings.layout :heading="__('Update password')">
        <form method="POST" wire:submit="updatePassword" class="space-y-5">
            <x-ui.input wire:model="current_password" :label="__('Current password')" type="password" required
                autocomplete="current-password" :error="$errors->first('current_password')" />
            <x-ui.input wire:model="password" :label="__('New password')" type="password" required
                autocomplete="new-password" :error="$errors->first('password')" />
            <x-ui.input wire:model="password_confirmation" :label="__('Confirm Password')" type="password" required
                autocomplete="new-password" :error="$errors->first('password_confirmation')" />

            <div class="flex items-center gap-4 pt-2">
                <x-ui.button type="submit" icon="check" wire:loading.attr="disabled" wire:target="updatePassword" data-test="update-password-button">
                    {{ __('Save') }}
                </x-ui.button>

                <x-action-message class="text-(--c-success-ink)" on="password-updated">
                    {{ __('Saved.') }}
                </x-action-message>
            </div>
        </form>
    </x-settings.layout>
</section>
