<?php

namespace App\Livewire\Chat;

use App\Livewire\Concerns\ModeratesContent;
use App\Livewire\Reports\ReportIndex;
use App\Models\Supabase\Report;
use App\Support\AuthorLookup;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

/**
 * Chat do app, somente leitura. As conversas são privadas: o painel só mostra mensagens que foram denunciadas
 * (a cópia guardada na denúncia) e números agregados, sem conteúdo. Não há busca nas mensagens e os anexos do
 * bucket privado `chat` não são exibidos.
 */
class ChatIndex extends Component
{
    use ModeratesContent;

    public string $statusFilter = '';

    protected $queryString = ['search', 'statusFilter'];

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    private function filteredQuery(): Builder
    {
        return Report::query()
            ->where('target_type', 'message')
            ->when(isset(ReportIndex::STATUSES[$this->statusFilter]), fn (Builder $q) => $q->where('status', $this->statusFilter))
            ->when(trim($this->search) !== '', function (Builder $q) {
                $like = $this->likePattern($this->search);

                $q->where(fn (Builder $q) => $q->whereRaw('reason ilike ?', [$like])->orWhereRaw('details ilike ?', [$like]));
            });
    }

    public function render()
    {
        $reports = $this->paginateSafely(fn (int $perPage) => $this->filteredQuery()
            ->orderByRaw("case status when 'pending' then 0 else 1 end")
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage));

        $totals = ['conversations' => 0, 'messages' => 0, 'last_24h' => 0, 'reported' => 0];

        if (! $this->connectionError) {
            try {
                $row = DB::connection('supabase')->table('messages')
                    ->selectRaw("count(*) as messages, count(distinct least(sender_id::text, recipient_id::text) || '|' || greatest(sender_id::text, recipient_id::text)) as conversations, count(*) filter (where created_at > now() - interval '24 hours') as last_24h")
                    ->first();
                $totals = [
                    'conversations' => (int) $row->conversations,
                    'messages' => (int) $row->messages,
                    'last_24h' => (int) $row->last_24h,
                    'reported' => Report::query()->where('target_type', 'message')->count(),
                ];
            } catch (QueryException) {
                $this->connectionError = true;
            }
        }

        $authors = $this->connectionError ? [] : AuthorLookup::find(
            collect($reports->items())->flatMap(fn (Report $r) => [$r->snapshot['author_id'] ?? null, $r->reporter_id])
        );

        return view('livewire.chat.chat-index', [
            'reports' => $reports,
            'totals' => $totals,
            'authors' => $authors,
        ]);
    }
}
