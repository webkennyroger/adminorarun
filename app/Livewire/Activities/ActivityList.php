<?php

namespace App\Livewire\Activities;

use App\Livewire\Concerns\ModeratesContent;
use App\Models\Supabase\Activity;
use App\Support\AuthorLookup;
use App\Support\ContentModeration;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Atividades do app (public.activities) com remoção moderada. Nunca lê o trajeto (route/route_preview):
 * o modelo Activity restringe as colunas lidas.
 */
class ActivityList extends Component
{
    use ModeratesContent;

    public const PRIVACIES = [
        'public' => 'Pública',
        'followers' => 'Seguidores',
        'private' => 'Privada',
    ];

    public string $sportFilter = '';

    public string $privacyFilter = '';

    public string $userSearch = '';

    public ?int $viewingId = null;

    protected $queryString = ['search', 'sportFilter', 'privacyFilter', 'userSearch'];

    public function updatingSportFilter(): void
    {
        $this->resetPage();
    }

    public function updatingPrivacyFilter(): void
    {
        $this->resetPage();
    }

    public function updatingUserSearch(): void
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
            $result = ContentModeration::remove('activity', (string) $id, $reason);
            $this->reportRemoval($result, 'Atividade removida.');
            $this->cancelRemoval();
            $this->closeView();
        });
    }

    private function baseQuery(): Builder
    {
        return Activity::query()
            ->select(Activity::readableColumns())
            ->selectSub('select count(*) from activity_likes where activity_likes.activity_id = activities.id', 'likes_count')
            ->selectSub('select count(*) from comments where comments.activity_id = activities.id', 'comments_count');
    }

    private function filteredQuery(): Builder
    {
        return $this->baseQuery()
            ->when($this->sportFilter !== '', fn (Builder $q) => $q->where('activities.sport_type', $this->sportFilter))
            ->when(isset(self::PRIVACIES[$this->privacyFilter]), fn (Builder $q) => $q->where('activities.privacy', $this->privacyFilter))
            ->when(trim($this->search) !== '', function (Builder $q) {
                $like = $this->likePattern($this->search);
                $q->where(fn (Builder $q) => $q->whereRaw('activities.title ilike ?', [$like])->orWhereRaw('activities.description ilike ?', [$like]));
            })
            ->when(trim($this->userSearch) !== '', fn (Builder $q) => $q->whereIn('activities.user_id', $this->authorIdsMatching($this->likePattern($this->userSearch))));
    }

    #[Layout('components.layouts.app')]
    public function render()
    {
        $activities = $this->paginateSafely(fn (int $perPage) => $this->filteredQuery()
            ->orderByDesc('activities.start_time')
            ->orderByDesc('activities.id')
            ->paginate($perPage));

        $viewing = null;
        $sports = [];

        if (! $this->connectionError) {
            try {
                $sports = DB::connection('supabase')->table('activities')->distinct()->orderBy('sport_type')->limit(100)->pluck('sport_type')->all();
                $viewing = $this->viewingId !== null ? $this->baseQuery()->find($this->viewingId) : null;
            } catch (QueryException) {
                $this->connectionError = true;
            }

            if ($viewing === null) {
                $this->viewingId = null;
            }
        }

        $authors = $this->connectionError ? [] : AuthorLookup::find(
            collect($activities->items())->pluck('user_id')->merge($viewing ? [$viewing->user_id] : [])
        );

        return view('livewire.activities.activity-index', [
            'activities' => $activities,
            'viewing' => $viewing,
            'sports' => $sports,
            'authors' => $authors,
        ]);
    }
}
