<?php

namespace App\Livewire\Audit;

use App\Models\AdminAuditLog;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class AuditIndex extends Component
{
    use WithPagination;

    #[Url]
    public string $action = '';

    #[Url]
    public string $admin = '';

    public int $perPage = 20;

    public function updatingAction(): void
    {
        $this->resetPage();
    }

    public function updatingAdmin(): void
    {
        $this->resetPage();
    }

    #[Layout('components.layouts.app')]
    public function render()
    {
        $logs = AdminAuditLog::query()
            ->with('admin:id,name')
            ->when($this->action !== '', fn ($query) => $query->where('action', $this->action))
            ->when(ctype_digit($this->admin), fn ($query) => $query->where('admin_id', (int) $this->admin))
            ->latest('created_at')
            ->latest('id')
            ->paginate($this->perPage);

        return view('livewire.audit.index', [
            'logs' => $logs,
            'actions' => AdminAuditLog::query()->distinct()->orderBy('action')->pluck('action'),
            'admins' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
