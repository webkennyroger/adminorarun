<section class="space-y-4">
    <div>
        <h3 class="label-caps text-(--c-danger-ink)">{{ __('Delete account') }}</h3>
        <p class="mt-1.5 text-xs text-(--text-muted)">{{ __('Delete your account and all of its resources') }}</p>
    </div>

    <x-ui.button variant="danger" icon="trash" type="button" x-data="" x-on:click.prevent="$dispatch('open-modal', 'delete-user')" data-test="delete-user-button">
        {{ __('Delete account') }}
    </x-ui.button>

    <x-ui.modal name="delete-user" maxWidth="md" icon="exclamation-triangle" :title="__('Delete account')" :open="$errors->isNotEmpty()">
        <form method="POST" wire:submit="deleteUser" id="delete-user-form" class="space-y-5" novalidate>
            <p class="text-[13px] text-(--text-secondary)">
                {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.') }}
            </p>

            <x-ui.input wire:model="password" :label="__('Password')" type="password" autocomplete="current-password" :error="$errors->first('password')" />
        </form>

        <x-slot:footer>
            <x-ui.button variant="ghost" type="button" @click="open = false">{{ __('Cancel') }}</x-ui.button>
            <x-ui.button variant="danger" icon="trash" type="submit" form="delete-user-form" wire:loading.attr="disabled" wire:target="deleteUser" data-test="confirm-delete-user-button">
                {{ __('Delete account') }}
            </x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</section>
