<?php

namespace App\Livewire\Users;

use App\Models\Supabase\AppUser;
use App\Support\AuditLogger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Throwable;

class UserShow extends Component
{
    public string $userId;

    /** Ação aguardando o motivo: 'suspend' | 'reactivate' | null. */
    public ?string $pendingAction = null;

    public string $reason = '';

    /** Confirmação exibida na própria tela depois de suspender/reativar. */
    public ?string $notice = null;

    public function mount(string $user): void
    {
        // Id do app é uuid: qualquer outra coisa nem chega ao banco.
        abort_unless(Str::isUuid($user), 404);

        $this->userId = $user;
    }

    public function startAction(string $action): void
    {
        if (! in_array($action, ['suspend', 'reactivate'], true)) {
            return;
        }

        $this->reset('reason', 'notice');
        $this->resetErrorBag();
        $this->pendingAction = $action;
    }

    public function cancelAction(): void
    {
        $this->reset('pendingAction', 'reason');
        $this->resetErrorBag();
    }

    public function confirmAction(): void
    {
        abort_unless(in_array($this->pendingAction, ['suspend', 'reactivate'], true), 422);

        $validated = $this->validate([
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'reason.required' => 'Informe o motivo.',
            'reason.min' => 'O motivo precisa ter pelo menos 3 caracteres.',
            'reason.max' => 'O motivo pode ter no máximo 500 caracteres.',
        ]);

        $user = AppUser::query()->withAccount()->where('profiles.id', $this->userId)->first();
        abort_if($user === null, 404);

        $suspend = $this->pendingAction === 'suspend';
        $target = $suspend ? AppUser::STATUS_BANNED : AppUser::STATUS_ACTIVE;

        if ($user->account_status === $target) {
            $this->addError('reason', $suspend ? 'Esta conta já está suspensa.' : 'Esta conta já está ativa.');

            return;
        }

        if (! AppUser::changeStatus($this->userId, $target)) {
            $this->addError('reason', 'Esta conta não tem registro de estado no banco do app; nada foi alterado.');

            return;
        }

        AuditLogger::record($suspend ? 'user.suspend' : 'user.reactivate', 'user', $this->userId, [
            'reason' => trim($validated['reason']),
            'from' => $user->account_status,
            'to' => $target,
            'name' => $user->fullName(),
        ]);

        $this->reset('pendingAction', 'reason');
        $this->notice = $suspend ? 'Conta suspensa.' : 'Conta reativada.';
    }

    #[Layout('components.layouts.app')]
    public function render()
    {
        $db = DB::connection('supabase');

        try {
            $user = AppUser::query()->withAccount()->where('profiles.id', $this->userId)->first();

            $stats = $user === null ? [] : [
                'activities' => $db->table('activities')->where('user_id', $this->userId)->count(),
                'posts' => $db->table('posts')->where('user_id', $this->userId)->count(),
                'followers' => $db->table('followers')->where('following_id', $this->userId)->count(),
                'following' => $db->table('followers')->where('follower_id', $this->userId)->count(),
            ];

            $reports = $user === null ? collect() : $db->table('reports')
                ->leftJoin('profiles as reporter', 'reporter.id', '=', 'reports.reporter_id')
                ->where('reports.reported_user_id', $this->userId)
                ->orderByDesc('reports.created_at')
                ->limit(10)
                ->get(['reports.id', 'reports.target_type', 'reports.reason', 'reports.status', 'reports.created_at', 'reporter.name as reporter_name'])
                ->map(function ($report) {
                    $report->created_at = Carbon::parse($report->created_at);

                    return $report;
                });
        } catch (Throwable $e) {
            report($e);

            return view('livewire.users.show', ['user' => null, 'stats' => [], 'reports' => collect(), 'unavailable' => true]);
        }

        abort_if($user === null, 404);

        return view('livewire.users.show', [
            'user' => $user,
            'stats' => $stats,
            'reports' => $reports,
            'unavailable' => false,
        ]);
    }
}
