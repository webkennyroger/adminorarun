<?php

namespace App\Livewire\Stories;

use App\Livewire\Concerns\ModeratesContent;
use App\Models\Supabase\Story;
use App\Support\AuthorLookup;
use App\Support\ContentModeration;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

/**
 * Stories do app (public.stories) com remoção moderada: a linha sai do banco e a mídia do bucket `stories`.
 */
class StoryIndex extends Component
{
    use ModeratesContent;

    public string $statusFilter = 'active';

    protected $queryString = ['search', 'statusFilter'];

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function confirmRemoval(): void
    {
        $this->ensureCanModerate();
        $reason = $this->validatedReason();
        $id = $this->removalId;

        $this->attempt(function () use ($id, $reason) {
            $result = ContentModeration::remove('story', (string) $id, $reason);
            $this->reportRemoval($result, 'Story removido.');
            $this->cancelRemoval();
        });
    }

    private function filteredQuery(): Builder
    {
        return Story::query()
            ->when($this->statusFilter === 'active', fn (Builder $q) => $q->whereRaw('stories.expires_at > now()')->orderBy('stories.expires_at'))
            ->when($this->statusFilter === 'expired', fn (Builder $q) => $q->whereRaw('stories.expires_at <= now()')->orderByDesc('stories.created_at'))
            ->when(! in_array($this->statusFilter, ['active', 'expired'], true), fn (Builder $q) => $q->orderByDesc('stories.created_at'))
            ->when(trim($this->search) !== '', fn (Builder $q) => $q->whereIn('stories.user_id', $this->authorIdsMatching($this->likePattern($this->search))));
    }

    public function render()
    {
        $stories = $this->paginateSafely(fn (int $perPage) => $this->filteredQuery()->orderByDesc('stories.id')->paginate($perPage));

        $totals = ['active' => 0, 'expired' => 0];

        if (! $this->connectionError) {
            try {
                $row = DB::connection('supabase')->table('stories')
                    ->selectRaw('count(*) filter (where expires_at > now()) as active, count(*) filter (where expires_at <= now()) as expired')
                    ->first();
                $totals = ['active' => (int) $row->active, 'expired' => (int) $row->expired];
            } catch (QueryException) {
                $this->connectionError = true;
            }
        }

        $authors = $this->connectionError ? [] : AuthorLookup::find(collect($stories->items())->pluck('user_id'));

        return view('livewire.stories.story-index', [
            'stories' => $stories,
            'totals' => $totals,
            'authors' => $authors,
        ]);
    }
}
