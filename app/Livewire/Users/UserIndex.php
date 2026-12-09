<?php

namespace App\Livewire\Users;

use App\Models\Supabase\AppUser;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

class UserIndex extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $status = '';

    public int $perPage = 15;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    #[Layout('components.layouts.app')]
    public function render()
    {
        $unavailable = false;

        try {
            $users = AppUser::query()
                ->withAccount()
                ->search($this->search)
                ->withAccountStatus($this->status)
                ->orderByDesc('profiles.created_at')
                ->orderBy('profiles.id')
                ->paginate($this->perPage);
        } catch (Throwable $e) {
            report($e);
            $unavailable = true;
            $users = new LengthAwarePaginator([], 0, $this->perPage);
        }

        return view('livewire.users.index', [
            'users' => $users,
            'unavailable' => $unavailable,
            'statuses' => AppUser::STATUS_LABELS,
        ]);
    }
}
