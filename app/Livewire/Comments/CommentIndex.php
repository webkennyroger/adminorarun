<?php

namespace App\Livewire\Comments;

use App\Livewire\Concerns\ModeratesContent;
use App\Models\Supabase\Comment;
use App\Support\AuthorLookup;
use App\Support\ContentModeration;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

/**
 * Comentários de posts, enquetes e atividades do app (public.comments) com remoção moderada.
 */
class CommentIndex extends Component
{
    use ModeratesContent;

    public string $targetFilter = '';

    public string $kindFilter = '';

    protected $queryString = ['search', 'targetFilter', 'kindFilter'];

    public function updatingTargetFilter(): void
    {
        $this->resetPage();
    }

    public function updatingKindFilter(): void
    {
        $this->resetPage();
    }

    public function confirmRemoval(): void
    {
        $this->ensureCanModerate();
        $reason = $this->validatedReason();
        $id = $this->removalId;

        $this->attempt(function () use ($id, $reason) {
            $result = ContentModeration::remove('comment', (string) $id, $reason);
            $this->reportRemoval($result, 'Comentário removido.');
            $this->cancelRemoval();
        });
    }

    private function filteredQuery(): Builder
    {
        return Comment::query()
            ->select('comments.*')
            ->selectSub('select count(*) from comments replies where replies.parent_id = comments.id', 'replies_count')
            ->when($this->targetFilter === 'post', fn (Builder $q) => $q->whereNotNull('comments.post_id'))
            ->when($this->targetFilter === 'activity', fn (Builder $q) => $q->whereNotNull('comments.activity_id'))
            ->when($this->kindFilter === 'root', fn (Builder $q) => $q->whereNull('comments.parent_id'))
            ->when($this->kindFilter === 'reply', fn (Builder $q) => $q->whereNotNull('comments.parent_id'))
            ->when($this->kindFilter === 'media', fn (Builder $q) => $q->whereNotNull('comments.media_path'))
            ->when(trim($this->search) !== '', function (Builder $q) {
                $like = $this->likePattern($this->search);

                $q->where(fn (Builder $q) => $q->whereRaw('comments.body ilike ?', [$like])
                    ->orWhereIn('comments.user_id', $this->authorIdsMatching($like)));
            });
    }

    public function render()
    {
        $comments = $this->paginateSafely(fn (int $perPage) => $this->filteredQuery()
            ->orderByDesc('comments.created_at')
            ->orderByDesc('comments.id')
            ->paginate($perPage));

        $authors = $this->connectionError ? [] : AuthorLookup::find(collect($comments->items())->pluck('user_id'));

        return view('livewire.comments.comment-index', [
            'comments' => $comments,
            'authors' => $authors,
        ]);
    }
}
