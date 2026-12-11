<?php

namespace App\Livewire\Profile;

use App\Actions\Users\DeleteUserAccount;
use App\Livewire\Actions\Logout;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use Stripe\Exception\ApiErrorException;

class DeleteUserForm extends Component
{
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

    public function render()
    {
        return view('livewire.profile.delete-user-form');
    }
}
