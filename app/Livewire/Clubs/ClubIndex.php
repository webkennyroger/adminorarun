<?php

namespace App\Livewire\Clubs;

use App\Livewire\Concerns\ManagesCatalog;
use App\Models\Supabase\Club;
use App\Models\Supabase\ClubMember;
use App\Support\AuditLogger;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Moderação de clubes criados por usuários do app (public.clubs). O painel lista, mostra os membros
 * (leitura) e remove/restaura: a remoção é soft delete (deleted_at), igual à função delete_club do app,
 * e exige um motivo, registrado na auditoria. Não edita dados do clube nem remove membros.
 */
class ClubIndex extends Component
{
    use ManagesCatalog, WithPagination;

    private const MEMBERS_PAGE = 20;

    private const MEMBERS_MAX = 200;

    public string $search = '';

    public int $perPage = 10;

    /** active | removed | all */
    public string $statusFilter = 'active';

    public ?int $viewingId = null;

    public int $membersLimit = self::MEMBERS_PAGE;

    public ?int $removingId = null;

    public string $reason = '';

    protected $queryString = ['search' => ['except' => '']];

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function view(int $id): void
    {
        if (! Club::whereKey($id)->exists()) {
            $this->toast('error', 'Clube não encontrado.');

            return;
        }

        $this->viewingId = $id;
        $this->membersLimit = self::MEMBERS_PAGE;
    }

    public function closeView(): void
    {
        $this->viewingId = null;
    }

    public function loadMoreMembers(): void
    {
        $this->membersLimit = min($this->membersLimit + self::MEMBERS_PAGE, self::MEMBERS_MAX);
    }

    public function confirmRemove(int $id): void
    {
        $this->removingId = $id;
        $this->reason = '';
        $this->resetErrorBag();
    }

    public function cancelRemove(): void
    {
        $this->removingId = null;
        $this->reason = '';
        $this->resetErrorBag();
    }

    public function remove(): void
    {
        $this->reason = trim($this->reason);
        $this->validate(
            ['reason' => ['required', 'string', 'min:5', 'max:500']],
            [
                'reason.required' => 'Informe o motivo da remoção.',
                'reason.min' => 'O motivo precisa ter pelo menos 5 caracteres.',
                'reason.max' => 'O motivo pode ter no máximo 500 caracteres.',
            ]
        );

        $club = $this->removingId ? Club::find($this->removingId) : null;

        if (! $club || $club->deleted_at) {
            $this->cancelRemove();
            $this->toast('error', 'Clube não encontrado.');

            return;
        }

        $club->update(['deleted_at' => now()]);

        AuditLogger::record('club.remove', 'club', $club->id, [
            'name' => $club->name,
            'creator_id' => $club->creator_id,
            'members_count' => $club->members_count,
            'reason' => $this->reason,
        ]);

        $this->cancelRemove();
        $this->toast('success', 'O clube foi removido e saiu do app.', 'Clube removido');
    }

    public function restore(int $id): void
    {
        $club = Club::find($id);

        if (! $club || ! $club->deleted_at) {
            $this->toast('error', 'Clube não encontrado.');

            return;
        }

        $club->update(['deleted_at' => null]);

        AuditLogger::record('club.restore', 'club', $club->id, ['name' => $club->name]);
        $this->toast('success', 'O clube voltou a aparecer no app.', 'Clube restaurado');
    }

    public function render()
    {
        $clubs = Club::query()
            ->leftJoin('profiles', 'profiles.id', '=', 'clubs.creator_id')
            ->select('clubs.*', 'profiles.name as creator_name')
            ->when($this->statusFilter === 'active', fn ($q) => $q->whereNull('clubs.deleted_at'))
            ->when($this->statusFilter === 'removed', fn ($q) => $q->whereNotNull('clubs.deleted_at'))
            ->when(trim($this->search) !== '', function ($q) {
                $pattern = $this->likePattern($this->search);
                $q->where(fn ($q) => $q
                    ->where('clubs.name', 'ilike', $pattern)
                    ->orWhere('clubs.city', 'ilike', $pattern)
                    ->orWhere('clubs.category', 'ilike', $pattern)
                    ->orWhere('profiles.name', 'ilike', $pattern));
            })
            ->orderByDesc('clubs.created_at')
            ->orderByDesc('clubs.id')
            ->paginate($this->perPage);

        $viewing = null;
        $members = collect();
        if ($this->viewingId) {
            $viewing = Club::query()
                ->leftJoin('profiles', 'profiles.id', '=', 'clubs.creator_id')
                ->select('clubs.*', 'profiles.name as creator_name')
                ->where('clubs.id', $this->viewingId)
                ->first();

            if ($viewing) {
                $members = ClubMember::query()
                    ->join('profiles', 'profiles.id', '=', 'club_members.user_id')
                    ->where('club_members.club_id', $viewing->id)
                    ->orderByRaw("case club_members.role when 'creator' then 0 when 'admin' then 1 else 2 end")
                    ->orderBy('club_members.created_at')
                    ->limit($this->membersLimit)
                    ->get(['club_members.user_id', 'club_members.role', 'club_members.created_at', 'profiles.name as user_name', 'profiles.nickname as user_nickname']);
            }
        }

        return view('livewire.clubs.club-index', [
            'clubs' => $clubs,
            'viewing' => $viewing,
            'members' => $members,
            'removing' => $this->removingId ? Club::find($this->removingId) : null,
            'roleLabels' => ['creator' => 'Criador', 'admin' => 'Administrador', 'member' => 'Membro'],
        ]);
    }
}
