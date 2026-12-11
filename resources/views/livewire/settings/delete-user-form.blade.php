<?php

use App\Actions\Users\DeleteUserAccount;
use App\Livewire\Actions\Logout;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Livewire\Volt\Component;
use Stripe\Exception\ApiErrorException;

new class extends Component {
    public string $password = '';

    /**
     * Delete the currently authenticated user.
     */
    public function deleteUser(Logout $logout): void
    {
        $this->validate([
            'password' => ['required', 'string', 'current_password'],
        ]);

        // Mesma exclusão da conta pelo app (arquivos e assinatura Stripe). Uma instância nova, para que o logout
        // não salve de volta o modelo já excluído. Se a assinatura não puder ser cancelada, nada é excluído.
        try {
            app(DeleteUserAccount::class)->execute(User::findOrFail(Auth::id()));
        } catch (ApiErrorException $e) {
            Log::error('Account deletion: could not cancel the subscription', ['user_id' => Auth::id(), 'error' => $e->getMessage()]);
            $this->addError('password', 'Não foi possível cancelar a assinatura agora. Tente novamente em instantes.');

            return;
        }

        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>

<section class="mt-8 space-y-4 pt-6 hairline-t">
    <div>
        <h3 class="label-caps text-(--c-danger-ink)">{{ __('Delete account') }}</h3>
        <p class="mt-1.5 text-xs text-(--text-muted)">{{ __('Delete your account and all of its resources') }}</p>
    </div>

    <x-ui.button variant="danger" icon="trash" type="button" x-data="" x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')" data-test="delete-user-button">
        {{ __('Delete account') }}
    </x-ui.button>

    <x-ui.modal name="confirm-user-deletion" maxWidth="md" icon="exclamation-triangle" :title="__('Delete account')" :open="$errors->isNotEmpty()">
        <form method="POST" wire:submit="deleteUser" id="confirm-user-deletion-form" class="space-y-5" novalidate>
            <p class="text-[13px] text-(--text-secondary)">
                {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.') }}
            </p>

            <x-ui.input wire:model="password" :label="__('Password')" type="password" autocomplete="current-password" :error="$errors->first('password')" />
        </form>

        <x-slot:footer>
            <x-ui.button variant="ghost" type="button" @click="open = false">{{ __('Cancel') }}</x-ui.button>
            <x-ui.button variant="danger" icon="trash" type="submit" form="confirm-user-deletion-form" wire:loading.attr="disabled" wire:target="deleteUser" data-test="confirm-delete-user-button">
                {{ __('Delete account') }}
            </x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</section>
