<x-layouts.auth :title="__('Log in')">
    <div class="flex flex-col gap-6">
        <x-auth-header :title="__('Log in to your account')" :description="__('Enter your email and password below to log in')" />

        <x-auth-session-status :status="session('status')" />

        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-5">
            @csrf

            <x-ui.input name="email" :label="__('Email address')" :value="old('email')" type="email" required autofocus
                autocomplete="email" placeholder="email@example.com" icon="envelope" :error="$errors->first('email')" />

            <div class="space-y-1.5">
                <x-ui.input name="password" :label="__('Password')" type="password" required
                    autocomplete="current-password" :placeholder="__('Password')" :error="$errors->first('password')" />

                @if (Route::has('password.request'))
                    <div class="text-right">
                        <a href="{{ route('password.request') }}" wire:navigate class="text-xs text-(--accent-blue) underline-offset-2 hover:underline">
                            {{ __('Forgot your password?') }}
                        </a>
                    </div>
                @endif
            </div>

            <x-ui.checkbox name="remember" :label="__('Remember me')" :checked="(bool) old('remember')" />

            <x-ui.button type="submit" class="w-full" data-test="login-button">{{ __('Log in') }}</x-ui.button>
        </form>
    </div>
</x-layouts.auth>
