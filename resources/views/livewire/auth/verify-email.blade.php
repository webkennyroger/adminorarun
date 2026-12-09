<x-layouts.auth :title="__('Resend verification email')">
    <div class="flex flex-col gap-6">
        <p class="text-center text-[13px] text-(--text-secondary)">
            {{ __('Please verify your email address by clicking on the link we just emailed to you.') }}
        </p>

        @if (session('status') == 'verification-link-sent')
            <x-ui.alert variant="success">
                {{ __('A new verification link has been sent to the email address you provided during registration.') }}
            </x-ui.alert>
        @endif

        <div class="flex flex-col items-center gap-3">
            <form method="POST" action="{{ route('verification.send') }}" class="w-full">
                @csrf
                <x-ui.button type="submit" class="w-full">{{ __('Resend verification email') }}</x-ui.button>
            </form>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <x-ui.button variant="ghost" size="sm" type="submit" data-test="logout-button">{{ __('Log out') }}</x-ui.button>
            </form>
        </div>
    </div>
</x-layouts.auth>
