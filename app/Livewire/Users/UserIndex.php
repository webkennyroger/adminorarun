<?php

namespace App\Livewire\Users;

use App\Actions\Users\DeleteUserAccount;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Stripe\Exception\ApiErrorException;

class UserIndex extends Component
{
    use WithFileUploads;
    use WithPagination;

    public $search = '';

    public $perPage = 10;

    public function updatedPerPage()
    {
        $this->resetPage();
    }

    public $showModal = false;

    public $isEditMode = false;

    public $userId;

    public $selected = [];

    public $selectAll = false;

    /** "Selecionar todos os N": vale para tudo o que a busca e o filtro atuais encontram, em todas as páginas. */
    public $allMatching = false;

    /** Filtro de plano/situação: '' (todos), 'premium', 'free' ou 'inactive'. */
    public $status = '';

    public $name = '';

    public $email = '';

    public $password = '';

    public $phone = '';

    public $city = '';

    public $state = '';

    public $image;

    public $currentImage;

    public $removePhoto = false;

    // Social Media
    public $mere = '';

    public $instagram = '';

    public $x = '';

    public $facebook = '';

    public $youtube = '';

    public $role = 'user';

    public $plan = 'free';

    protected function rules()
    {
        return [
            'name' => 'required|string|min:3',
            'email' => 'required|email|unique:users,email,'.$this->userId,
            'password' => $this->isEditMode ? ['nullable', Password::defaults()] : ['required', Password::defaults()],
            'phone' => 'nullable|string',
            'city' => 'nullable|string',
            'state' => 'nullable|string',
            'image' => 'nullable|image|max:1024', // 1MB Max
            'mere' => 'nullable|string',
            'instagram' => 'nullable|string',
            'x' => 'nullable|string',
            'facebook' => 'nullable|string',
            'youtube' => 'nullable|string',
            'role' => 'sometimes|in:admin,manager,user',
            'plan' => 'sometimes|in:free,monthly,annual',
        ];
    }

    /**
     * Quem pode agir sobre a conta: o super-admin só é alterado por ele mesmo; administradores só por
     * administradores (o gerente nunca edita, redefine senha, exclui nem suspende admin ou super-admin).
     */
    private function canManageUser(User $target): bool
    {
        $actor = auth()->user();

        if ($target->isSuperAdmin()) {
            return $actor->isSuperAdmin();
        }

        return $target->isAdmin() ? $actor->isAdmin() : true;
    }

    /** Recusa a ação com um aviso amigável; devolve true quando a ação deve parar. */
    private function denyUser(User $target, bool $isDeletion = false): bool
    {
        if ($isDeletion && $target->id === auth()->id()) {
            $message = 'Você não pode excluir a própria conta pelo painel.';
        } elseif ($isDeletion && $target->isSuperAdmin()) {
            $message = 'O super-administrador não pode ser excluído pelo painel.';
        } elseif (! $this->canManageUser($target)) {
            $message = 'Você não tem permissão para alterar este usuário.';
        } else {
            return false;
        }

        $this->dispatch('toast', [
            'type' => 'error',
            'message' => $message,
            'title' => 'Ação não permitida',
        ]);

        return true;
    }

    public function setStatus($status)
    {
        $this->status = in_array($status, ['premium', 'free', 'inactive'], true) ? $status : '';
        $this->clearSelection();
        $this->resetPage();
    }

    public function updatedSearch()
    {
        $this->clearSelection();
        $this->resetPage();
    }

    public function updatedSelected()
    {
        $this->allMatching = false;
    }

    public function selectAllMatching()
    {
        $this->allMatching = true;
        $this->selected = $this->getUsersQuery()->pluck('users.id')->map(fn ($id) => (string) $id)->all();
    }

    public function clearSelection()
    {
        $this->selected = [];
        $this->selectAll = false;
        $this->allMatching = false;
    }

    public function selectedCount()
    {
        return is_array($this->selected) ? count($this->selected) : 0;
    }

    public function deleteSelected()
    {
        // O administrador logado nunca entra na exclusão em massa.
        $ids = collect($this->selected)->reject(fn ($id) => (int) $id === auth()->id())->all();
        $deleteUserAccount = app(DeleteUserAccount::class);
        $count = 0;
        $failed = [];
        $protected = [];

        // Mesma exclusão da conta pelo app: apaga os arquivos e cancela a assinatura Stripe. Quem não puder
        // ter a assinatura cancelada não é excluído, e os demais seguem.
        User::whereIn('id', $ids)->chunkById(100, function ($users) use ($deleteUserAccount, &$count, &$failed, &$protected) {
            foreach ($users as $user) {
                // Super-admin nunca é excluído; admins só por admins.
                if ($user->isSuperAdmin() || ! $this->canManageUser($user)) {
                    $protected[] = $user->name;

                    continue;
                }

                try {
                    $deleteUserAccount->execute($user);
                    $count++;
                } catch (ApiErrorException $e) {
                    Log::error('Users panel: could not cancel the subscription', ['user_id' => $user->id, 'error' => $e->getMessage()]);
                    $failed[] = $user->name;
                }
            }
        });
        $this->clearSelection();

        if ($protected !== []) {
            $this->dispatch('toast', [
                'type' => 'error',
                'message' => 'Você não tem permissão para excluir: '.implode(', ', $protected).'. Esses usuários foram mantidos.',
                'title' => 'Ação não permitida',
            ]);
        }

        if ($count > 0 || ($failed === [] && $protected === [])) {
            $message = $count === 1
                ? 'O usuário selecionado foi excluído do sistema!'
                : "{$count} usuários foram excluídos com sucesso!";

            $this->dispatch('toast', [
                'type' => 'error',
                'message' => $message,
                'title' => 'Exclusão realizada',
            ]);
        }

        if ($failed !== []) {
            $this->dispatch('toast', [
                'type' => 'error',
                'message' => 'Não foi possível cancelar a assinatura de: '.implode(', ', $failed).'. Esses usuários não foram excluídos; tente novamente em instantes.',
                'title' => 'Exclusão não concluída',
            ]);
        }
    }

    private function getUsersQuery()
    {
        return User::with('profile')
            ->where(function ($query) {
                $query->where('name', 'like', '%'.$this->search.'%')
                    ->orWhere('email', 'like', '%'.$this->search.'%');
            })
            ->when($this->status !== '', fn ($query) => $this->applyStatus($query, $this->status));
    }

    /** Assinante = plano diferente de gratuito; gratuito = plano free/vazio ou sem perfil (mesma regra do painel). */
    private function applyStatus($query, string $status)
    {
        return match ($status) {
            'premium' => $query->whereHas('profile', fn ($q) => $q->whereNotNull('plan')->where('plan', '!=', '')->where('plan', '!=', 'free')),
            'free' => $query->where(function ($q) {
                $q->doesntHave('profile')->orWhereHas('profile', fn ($p) => $p->whereNull('plan')->orWhere('plan', '')->orWhere('plan', 'free'));
            }),
            'inactive' => $query->whereHas('profile', fn ($q) => $q->where('status', 'inactive')),
            default => $query,
        };
    }

    /** Totais das abas de filtro (independem da busca). */
    private function statusCounts(): array
    {
        return [
            'all' => User::count(),
            'premium' => $this->applyStatus(User::query(), 'premium')->count(),
            'free' => $this->applyStatus(User::query(), 'free')->count(),
            'inactive' => $this->applyStatus(User::query(), 'inactive')->count(),
        ];
    }

    public function toggleSelectAll()
    {
        // Ensure $selected is always an array
        if (! is_array($this->selected)) {
            $this->selected = [];
        }

        $perPage = $this->perPage == -1 ? 100000 : $this->perPage;

        if (count($this->selected) > 0) {
            // If any are selected, deselect all
            $this->clearSelection();
        } else {
            // Select all on current page
            $this->selected = $this->getUsersQuery()
                ->paginate($perPage)
                ->pluck('id')
                ->toArray();
            $this->selectAll = true;
        }
    }

    public function create()
    {
        $this->resetValidation();
        $this->reset(['name', 'email', 'password', 'phone', 'city', 'state', 'image', 'currentImage', 'removePhoto', 'mere', 'instagram', 'x', 'facebook', 'youtube', 'userId', 'role', 'plan']);
        $this->isEditMode = false;
        $this->showModal = true;
        $this->dispatch('open-modal', 'user-form');
    }

    public function edit($id)
    {
        $this->resetValidation();
        $user = User::with('profile')->findOrFail($id);

        if ($this->denyUser($user)) {
            return;
        }

        $this->reset(['image', 'removePhoto']);
        $this->userId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;

        // Profile Data
        $profile = $user->profile;
        $this->phone = $profile?->phone;
        $this->city = $profile?->city;
        $this->state = $profile?->state;
        $this->currentImage = $profile?->image ? \Storage::url($profile->image) : null;

        $this->mere = $profile?->mere;
        $this->instagram = $profile?->instagram;
        $this->x = $profile?->x;
        $this->facebook = $profile?->facebook;
        $this->youtube = $profile?->youtube;
        $this->role = $profile?->role ?? 'user';
        $this->plan = $profile?->plan ?? 'free';

        $this->isEditMode = true;
        $this->showModal = true;
        $this->dispatch('open-modal', 'user-form');
    }

    public function store()
    {
        $this->validate();

        $user = User::create([
            'name' => $this->name,
            'email' => $this->email,
            'password' => \Hash::make($this->password),
        ]);

        $profileData = [
            'phone' => $this->phone,
            'city' => $this->city,
            'state' => $this->state,
            'mere' => $this->mere,
            'instagram' => $this->instagram,
            'x' => $this->x,
            'facebook' => $this->facebook,
            'youtube' => $this->youtube,
            'status' => 'active', // Default
            'plan' => 'free', // Default
        ];

        if (auth()->user()->isSuperAdmin()) {
            $profileData['role'] = $this->role;
            $profileData['plan'] = $this->plan;
        }

        if ($this->image) {
            $profileData['image'] = $this->image->store('profile-photos', 'public');
        }

        $user->profile()->create($profileData);

        $this->closeModal();
        $this->dispatch('toast', [
            'type' => 'success',
            'message' => 'O usuário "'.$this->name.'" foi cadastrado com sucesso!',
            'title' => 'Novo usuário criado',
        ]);
    }

    public function update()
    {
        $this->validate();

        $user = User::findOrFail($this->userId);

        if ($this->denyUser($user)) {
            return;
        }

        $user->update([
            'name' => $this->name,
            'email' => $this->email,
        ]);

        if ($this->password) {
            $user->update(['password' => \Hash::make($this->password)]);
            // A senha redefinida pelo painel derruba as sessões do app dessa conta.
            $user->tokens()->delete();
        }

        $profileData = [
            'phone' => $this->phone,
            'city' => $this->city,
            'state' => $this->state,
            'mere' => $this->mere,
            'instagram' => $this->instagram,
            'x' => $this->x,
            'facebook' => $this->facebook,
            'youtube' => $this->youtube,
        ];

        if (auth()->user()->isSuperAdmin()) {
            $profileData['role'] = $this->role;
            $profileData['plan'] = $this->plan;
        }

        if ($this->image) {
            $profileData['image'] = $this->image->store('profile-photos', 'public');
        } elseif ($this->removePhoto) {
            $profileData['image'] = null;
        }

        if ($user->profile) {
            $user->profile->update($profileData);
        } else {
            $user->profile()->create($profileData);
        }

        $this->closeModal();
        $this->dispatch('toast', [
            'type' => 'info',
            'message' => 'Os dados do usuário "'.$this->name.'" foram atualizados!',
            'title' => 'Usuário atualizado',
        ]);
    }

    public $confirmingDeletion = false;

    public $userToDelete;

    public function confirmDelete($id)
    {
        $user = User::findOrFail($id);

        if ($this->denyUser($user, true)) {
            return;
        }

        $this->userToDelete = $user;
        $this->confirmingDeletion = true;
    }

    public function delete($id = null)
    {
        if ($id !== null) {
            $this->userToDelete = User::find($id);
        }

        if ($this->userToDelete && $this->denyUser($this->userToDelete, true)) {
            $this->confirmingDeletion = false;
            $this->userToDelete = null;

            return;
        }

        if ($this->userToDelete) {
            $userName = $this->userToDelete->name;
            $deleteUserAccount = app(DeleteUserAccount::class);

            // Mesma exclusão da conta pelo app: apaga os arquivos e cancela a assinatura Stripe.
            try {
                $deleteUserAccount->execute($this->userToDelete);

                $this->dispatch('toast', [
                    'type' => 'error',
                    'message' => 'O usuário "'.$userName.'" foi removido do sistema!',
                    'title' => 'Usuário excluído',
                ]);
            } catch (ApiErrorException $e) {
                Log::error('Users panel: could not cancel the subscription', ['user_id' => $this->userToDelete->id, 'error' => $e->getMessage()]);

                $this->dispatch('toast', [
                    'type' => 'error',
                    'message' => 'Não foi possível cancelar a assinatura de "'.$userName.'" agora. O usuário não foi excluído; tente novamente em instantes.',
                    'title' => 'Exclusão não concluída',
                ]);
            }
        }

        $this->confirmingDeletion = false;
        $this->userToDelete = null;
    }

    public function toggleStatus($id)
    {
        $user = User::with('profile')->findOrFail($id);

        if ($this->denyUser($user)) {
            return;
        }

        if ($user->profile) {
            $newStatus = $user->profile->status === 'active' ? 'inactive' : 'active';

            if ($newStatus === 'inactive' && $user->id === auth()->id()) {
                $this->dispatch('toast', [
                    'type' => 'error',
                    'message' => 'Você não pode desativar a própria conta pelo painel.',
                    'title' => 'Ação não permitida',
                ]);

                return;
            }

            $user->profile->status = $newStatus;
            $user->profile->save();

            // Conta desativada perde o acesso ao app na hora: revoga os tokens.
            if ($newStatus === 'inactive') {
                $user->tokens()->delete();
            }

            $statusText = $newStatus === 'active' ? 'ativado' : 'desativado';
            $this->dispatch('toast', [
                'type' => 'info',
                'message' => 'O usuário "'.$user->name.'" foi '.$statusText.' com sucesso!',
                'title' => 'Status atualizado',
            ]);
        } else {
            $user->profile()->create(['status' => 'active']);
            $this->dispatch('toast', [
                'type' => 'success',
                'message' => 'Perfil criado e ativado para "'.$user->name.'"!',
                'title' => 'Perfil criado',
            ]);
        }
    }

    public function closeModal()
    {
        $this->showModal = false;
        $this->dispatch('close-modal', 'user-form');
    }

    public function render()
    {
        if ($this->perPage == -1) {
            // Show all without pagination
            $users = $this->getUsersQuery()->get();

            // Create a manual paginator for compatibility with the view
            $users = new LengthAwarePaginator(
                $users,
                $users->count(),
                $users->count(),
                1,
                ['path' => request()->url()]
            );
        } else {
            $users = $this->getUsersQuery()->paginate($this->perPage);
        }

        return view('livewire.users.index', [
            'users' => $users,
            'counts' => $this->statusCounts(),
        ])->title('Usuários');
    }
}
