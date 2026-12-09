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
    @include('partials.settings-heading')

    <x-settings.layout :heading="__('Update password')" :subheading="__('Ensure your account is using a long, random password to stay secure')">
        <form method="POST" wire:submit="updatePassword" class="space-y-5">
            <x-ui.input
                wire:model="current_password"
                :label="__('Current password')"
                :error="$errors->first('current_password')"
                type="password"
                required
                autocomplete="current-password"
            />
            <x-ui.input
                wire:model="password"
                :label="__('New password')"
                :error="$errors->first('password')"
                type="password"
                required
                autocomplete="new-password"
            />
            <x-ui.input
                wire:model="password_confirmation"
                :label="__('Confirm Password')"
                :error="$errors->first('password_confirmation')"
                type="password"
                required
                autocomplete="new-password"
            />

            <div class="flex items-center justify-end gap-4">
                <x-action-message class="text-(--c-success-ink)" on="password-updated">
                    {{ __('Saved.') }}
                </x-action-message>

                <x-ui.button type="submit" icon="check" data-test="update-password-button">
                    {{ __('Save') }}
                </x-ui.button>
            </div>
        </form>
    </x-settings.layout>
</section>
