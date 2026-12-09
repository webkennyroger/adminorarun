<?php

namespace App\Livewire\Segments;

use App\Livewire\Concerns\ManagesCatalog;
use App\Models\Supabase\Segment;
use App\Models\Supabase\SegmentEffort;
use App\Support\AuditLogger;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Moderação de segmentos criados por usuários do app (public.segments). O painel lista, mostra a
 * localização e o ranking de esforços (leitura) e remove. Não há coluna de ocultação: a remoção é
 * definitiva (apaga também os esforços, por cascata) e por isso exige um motivo, registrado na auditoria.
 * A geometria nunca é editada aqui.
 */
class SegmentIndex extends Component
{
    use ManagesCatalog, WithPagination;

    public string $search = '';

    public int $perPage = 10;

    public string $sportFilter = '';

    public ?int $viewingId = null;

    public ?int $removingId = null;

    public string $reason = '';

    protected $queryString = ['search' => ['except' => '']];

    public function updatingSportFilter(): void
    {
        $this->resetPage();
    }

    public function view(int $id): void
    {
        if (! Segment::whereKey($id)->exists()) {
            $this->toast('error', 'Segmento não encontrado.');

            return;
        }

        $this->viewingId = $id;
    }

    public function closeView(): void
    {
        $this->viewingId = null;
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

        $segment = $this->removingId ? Segment::find($this->removingId) : null;

        if (! $segment) {
            $this->cancelRemove();
            $this->toast('error', 'Segmento não encontrado.');

            return;
        }

        $efforts = $segment->efforts()->count();
        $segment->delete();

        AuditLogger::record('segment.remove', 'segment', $segment->id, [
            'name' => $segment->name,
            'sport_type' => $segment->sport_type,
            'created_by' => $segment->created_by,
            'efforts_removed' => $efforts,
            'reason' => $this->reason,
        ]);

        if ($this->viewingId === $segment->id) {
            $this->viewingId = null;
        }
        $this->cancelRemove();
        $this->toast('success', 'O segmento foi removido.', 'Segmento removido');
    }

    public function render()
    {
        $segments = Segment::query()
            ->leftJoin('profiles', 'profiles.id', '=', 'segments.created_by')
            ->select('segments.*', 'profiles.name as creator_name', 'profiles.nickname as creator_nickname')
            ->selectSub(
                SegmentEffort::query()->selectRaw('count(*)')->whereColumn('segment_efforts.segment_id', 'segments.id'),
                'efforts_count'
            )
            ->when($this->sportFilter !== '', fn ($q) => $q->where('segments.sport_type', $this->sportFilter))
            ->when(trim($this->search) !== '', function ($q) {
                $pattern = $this->likePattern($this->search);
                $q->where(fn ($q) => $q->where('segments.name', 'ilike', $pattern)->orWhere('profiles.name', 'ilike', $pattern));
            })
            ->orderByDesc('segments.created_at')
            ->orderByDesc('segments.id')
            ->paginate($this->perPage);

        $viewing = null;
        $leaderboard = collect();
        if ($this->viewingId) {
            $viewing = Segment::query()
                ->leftJoin('profiles', 'profiles.id', '=', 'segments.created_by')
                ->select('segments.*', 'profiles.name as creator_name', 'profiles.nickname as creator_nickname')
                ->where('segments.id', $this->viewingId)
                ->first();

            if ($viewing) {
                // Leitura crua do ranking (sem as regras de privacidade do app): é para moderar.
                $leaderboard = SegmentEffort::query()
                    ->join('profiles', 'profiles.id', '=', 'segment_efforts.user_id')
                    ->where('segment_efforts.segment_id', $viewing->id)
                    ->orderBy('segment_efforts.duration_seconds')
                    ->orderBy('segment_efforts.achieved_at')
                    ->limit(20)
                    ->get(['segment_efforts.id', 'segment_efforts.duration_seconds', 'segment_efforts.achieved_at', 'profiles.name as user_name', 'profiles.nickname as user_nickname']);
            }
        }

        return view('livewire.segments.segment-index', [
            'segments' => $segments,
            'sportTypes' => Segment::query()->distinct()->orderBy('sport_type')->limit(100)->pluck('sport_type'),
            'viewing' => $viewing,
            'leaderboard' => $leaderboard,
            'removing' => $this->removingId ? Segment::find($this->removingId) : null,
        ]);
    }
}
