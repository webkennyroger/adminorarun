<?php

namespace App\Livewire\Feed;

use App\Livewire\Concerns\ModeratesContent;
use App\Models\Supabase\Post;
use App\Support\AuthorLookup;
use App\Support\ContentModeration;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Livewire\Component;

/**
 * Posts e enquetes do app (public.posts) com remoção moderada.
 */
class FeedIndex extends Component
{
    use ModeratesContent;

    public const SCOPES = [
        'timeline' => 'Linha do tempo',
        'community' => 'Comunidade',
        'club' => 'Clube',
    ];

    public string $typeFilter = '';

    public string $scopeFilter = '';

    public ?int $viewingId = null;

    protected $queryString = ['search', 'typeFilter', 'scopeFilter'];

    public function updatingTypeFilter(): void
    {
        $this->resetPage();
    }

    public function updatingScopeFilter(): void
    {
        $this->resetPage();
    }

    public function view(int $id): void
    {
        $this->viewingId = $id;
    }

    public function closeView(): void
    {
        $this->viewingId = null;
    }

    public function confirmRemoval(): void
    {
        $this->ensureCanModerate();
        $reason = $this->validatedReason();
        $id = $this->removalId;

        $this->attempt(function () use ($id, $reason) {
            $result = ContentModeration::remove('post', (string) $id, $reason);
            $this->reportRemoval($result, 'Publicação removida.');
            $this->cancelRemoval();
            $this->closeView();
        });
    }

    private function baseQuery(): Builder
    {
        return Post::query()
            ->select('posts.*')
            ->selectSub('select count(*) from post_likes where post_likes.post_id = posts.id', 'likes_count')
            ->selectSub('select count(*) from comments where comments.post_id = posts.id', 'comments_count')
            ->selectSub('select count(*) from poll_votes where poll_votes.post_id = posts.id', 'votes_count');
    }

    private function filteredQuery(): Builder
    {
        return $this->baseQuery()
            ->when(in_array($this->typeFilter, ['post', 'poll'], true), fn (Builder $q) => $q->where('posts.type', $this->typeFilter))
            ->when(isset(self::SCOPES[$this->scopeFilter]), fn (Builder $q) => $q->where('posts.scope', $this->scopeFilter))
            ->when(trim($this->search) !== '', function (Builder $q) {
                $like = $this->likePattern($this->search);

                $q->where(function (Builder $q) use ($like) {
                    $q->whereRaw('posts.title ilike ?', [$like])
                        ->orWhereRaw('posts.content ilike ?', [$like])
                        ->orWhereIn('posts.user_id', $this->authorIdsMatching($like));
                });
            });
    }

    public function render()
    {
        $posts = $this->paginateSafely(fn (int $perPage) => $this->filteredQuery()
            ->orderByDesc('posts.created_at')
            ->orderByDesc('posts.id')
            ->paginate($perPage));

        $viewing = null;

        if (! $this->connectionError && $this->viewingId !== null) {
            try {
                $viewing = $this->findDetailed($this->viewingId);
            } catch (QueryException) {
                $this->connectionError = true;
            }

            if ($viewing === null && ! $this->connectionError) {
                $this->viewingId = null;
            }
        }

        $authors = $this->connectionError ? [] : AuthorLookup::find(
            collect($posts->items())->pluck('user_id')->merge($viewing ? [$viewing->user_id] : [])
        );

        return view('livewire.feed.feed-index', [
            'posts' => $posts,
            'viewing' => $viewing,
            'authors' => $authors,
        ]);
    }

    private function findDetailed(int $id): ?Post
    {
        return $this->baseQuery()->with('options')->find($id);
    }
}
