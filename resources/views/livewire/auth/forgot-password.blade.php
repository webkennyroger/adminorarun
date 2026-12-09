<x-layouts.auth :title="__('Forgot password')">
    <div class="flex flex-col gap-6">
        <x-auth-header :title="__('Forgot password')" :description="__('Enter your email to receive a password reset link')" />

        <x-auth-session-status :status="session('status')" />

        <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-5">
            @csrf

            <x-ui.input name="email" :label="__('Email Address')" type="email" required autofocus
                placeholder="email@example.com" :error="$errors->first('email')" />

            <x-ui.button type="submit" class="w-full" data-test="email-password-reset-link-button">
                {{ __('Email password reset link') }}
            </x-ui.button>
        </form>

        <p class="text-center text-[13px] text-(--text-secondary)">
            {{ __('Or, return to') }}
            <a href="{{ route('login') }}" wire:navigate class="text-(--accent-blue) underline-offset-2 hover:underline">{{ __('log in') }}</a>
        </p>
    </div>
</x-layouts.auth>
