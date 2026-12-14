<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Club;
use App\Models\ClubJoinRequest;
use App\Support\ContentAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ClubController extends Controller
{
    public function index(Request $request)
    {
        $query = Club::query()->visibleTo($request->user());

        // Filter by category
        if ($request->has('category') && $request->category !== 'all') {
            $query->where('category', $request->category);
        }

        // Filter by location
        if ($request->has('city')) {
            $query->where('city', 'like', '%'.$request->city.'%');
        }
        if ($request->has('state')) {
            $query->where('state', $request->state);
        }

        // Search by name
        if ($request->has('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%'.$request->search.'%')
                    ->orWhere('description', 'like', '%'.$request->search.'%');
            });
        }

        // Sort
        $sortBy = $request->get('sort', 'created_at');
        $order = $request->get('order', 'desc');
        $query->orderBy($sortBy, $order);

        $clubs = $query->paginate($request->get('per_page', 15));

        // Add is_following for each club (e as solicitações pendentes do usuário, em uma consulta só)
        $userId = Auth::id();
        $pendingClubIds = $this->pendingClubIds($userId, $clubs->getCollection()->pluck('id'));
        $clubs->getCollection()->transform(function ($club) use ($userId, $pendingClubIds) {
            $club->is_following = $club->isMember($userId);
            $club->join_request_status = in_array($club->id, $pendingClubIds) ? ClubJoinRequest::STATUS_PENDING : null;

            return $club;
        });

        return response()->json($clubs);
    }

    public function myClubs(Request $request)
    {
        $userId = Auth::id();
        $clubs = Club::whereHas('members', function ($query) use ($userId) {
            $query->where('user_id', $userId);
        })->get();

        $clubs->transform(function ($club) use ($userId) {
            $club->is_following = true;
            $club->join_request_status = null;
            $club->role = $club->getMemberRole($userId);

            return $club;
        });

        return response()->json($clubs);
    }

    public function show($id)
    {
        $club = Club::findOrFail($id);
        if (! $club->isVisibleTo(Auth::user())) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $club->is_following = $club->isMember(Auth::id());
        $club->join_request_status = $this->pendingClubIds(Auth::id(), [$club->id]) ? ClubJoinRequest::STATUS_PENDING : null;
        $club->pending_requests_count = $club->canModerate(Auth::user())
            ? $club->joinRequests()->pending()->whereNotIn('user_id', ContentAccess::hiddenUserIds())->count()
            : 0;

        return response()->json($club);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'city' => 'required|string|max:255',
            'state' => 'required|string|max:255',
            'category' => 'required|string|max:255',
            'is_public' => 'boolean',
            'image' => 'nullable|image|max:2048',
            'avatar' => 'nullable|image|max:1024',
        ]);

        $user = Auth::user();

        $club = Club::create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'city' => $validated['city'],
            'state' => $validated['state'],
            'category' => $validated['category'],
            'is_public' => $validated['is_public'] ?? true,
            'creator_id' => $user->id,
            'creator_name' => $user->name,
            'members_count' => 1,
            'image' => 'assets/images/defaults/club_cover.png',
            'avatar' => 'assets/images/defaults/club_avatar.png',
        ]);

        // Add creator as member with role 'creator'
        $club->members()->attach($user->id, ['role' => 'creator']);

        $club->is_following = true;
        $club->role = 'creator';

        return response()->json($club, 201);
    }

    public function update(Request $request, $id)
    {
        $club = Club::findOrFail($id);

        // Check if user is admin/creator of the club
        $role = $club->getMemberRole(Auth::id());
        if (! in_array($role, ['creator', 'admin'])) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'city' => 'sometimes|string|max:255',
            'state' => 'sometimes|string|max:255',
            'category' => 'sometimes|string|max:255',
            'is_public' => 'sometimes|boolean',
        ]);

        $club->update($validated);

        return response()->json($club);
    }

    public function destroy($id)
    {
        $club = Club::findOrFail($id);

        // Check if user is creator of the club
        $role = $club->getMemberRole(Auth::id());
        if ($role !== 'creator') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $club->delete();

        return response()->json(['message' => 'Club deleted successfully']);
    }

    public function join(Request $request, $id)
    {
        $club = Club::findOrFail($id);
        $user = Auth::user();

        if ($club->isMember($user->id)) {
            return response()->json(['message' => 'Already a member'], 400);
        }

        // Clube público (e admin do sistema) entra direto; privado depende da aprovação do criador/admin.
        if ($club->is_public || $user->isAdmin()) {
            $club->joinRequests()->where('user_id', $user->id)->pending()->delete();
            $this->addMember($club, $user->id);

            return response()->json(['message' => 'Joined successfully', 'is_following' => true, 'status' => 'joined']);
        }

        $existing = $club->joinRequests()->where('user_id', $user->id)->first();

        if ($existing?->status === ClubJoinRequest::STATUS_REJECTED
            && $existing->decided_at?->gt(now()->subDays(ClubJoinRequest::RETRY_AFTER_DAYS))) {
            return response()->json(['message' => 'Aguarde alguns dias para solicitar de novo.'], 422);
        }

        if ($existing?->status !== ClubJoinRequest::STATUS_PENDING) {
            ClubJoinRequest::updateOrCreate(
                ['club_id' => $club->id, 'user_id' => $user->id],
                ['status' => ClubJoinRequest::STATUS_PENDING, 'decided_by' => null, 'decided_at' => null],
            );
        }

        return response()->json(['message' => 'Solicitação enviada', 'is_following' => false, 'status' => 'pending']);
    }

    public function cancelJoinRequest($id)
    {
        $club = Club::findOrFail($id);

        $deleted = $club->joinRequests()->where('user_id', Auth::id())->pending()->delete();
        if (! $deleted) {
            return response()->json(['message' => 'Solicitação não encontrada'], 404);
        }

        return response()->json(['message' => 'Solicitação cancelada', 'status' => null]);
    }

    public function joinRequests($id)
    {
        $club = Club::findOrFail($id);
        if (! $club->canModerate(Auth::user())) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $requests = $club->joinRequests()->pending()
            ->whereNotIn('user_id', ContentAccess::hiddenUserIds())
            ->with('user.profile')
            ->orderBy('created_at')->orderBy('id')
            ->limit(100)
            ->get()
            ->map(fn ($joinRequest) => [
                'id' => $joinRequest->id,
                'user_id' => $joinRequest->user_id,
                'name' => $joinRequest->user->name,
                'image_url' => $joinRequest->user->image_url,
                'created_at' => $joinRequest->created_at,
            ]);

        return response()->json(['data' => $requests]);
    }

    public function approveJoinRequest($id, $requestId)
    {
        return $this->decideJoinRequest($id, $requestId, ClubJoinRequest::STATUS_APPROVED);
    }

    public function rejectJoinRequest($id, $requestId)
    {
        return $this->decideJoinRequest($id, $requestId, ClubJoinRequest::STATUS_REJECTED);
    }

    private function decideJoinRequest($id, $requestId, string $status)
    {
        $club = Club::findOrFail($id);
        $user = Auth::user();
        if (! $club->canModerate($user)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $joinRequest = $club->joinRequests()->findOrFail($requestId);

        $decided = DB::transaction(function () use ($club, $joinRequest, $status, $user) {
            // Só a primeira decisão vale: o UPDATE condicional protege contra dois cliques simultâneos.
            $updated = ClubJoinRequest::whereKey($joinRequest->id)->pending()->update([
                'status' => $status,
                'decided_by' => $user->id,
                'decided_at' => now(),
            ]);

            if ($updated && $status === ClubJoinRequest::STATUS_APPROVED) {
                $this->addMember($club, $joinRequest->user_id);
            }

            return (bool) $updated;
        });

        if (! $decided) {
            return response()->json(['message' => 'Solicitação já decidida'], 422);
        }

        return response()->json([
            'message' => $status === ClubJoinRequest::STATUS_APPROVED ? 'Solicitação aprovada' : 'Solicitação recusada',
            'status' => $status,
        ]);
    }

    /** Anexa como membro sem duplicar e só então soma o contador. */
    private function addMember(Club $club, $userId): void
    {
        $result = $club->members()->syncWithoutDetaching([$userId => ['role' => 'member']]);
        if ($result['attached']) {
            $club->increment('members_count');
        }
    }

    /** IDs (dos clubes informados) em que o usuário tem solicitação pendente: uma consulta só. */
    private function pendingClubIds($userId, $clubIds): array
    {
        return ClubJoinRequest::where('user_id', $userId)->pending()
            ->whereIn('club_id', $clubIds)
            ->pluck('club_id')->all();
    }

    public function leave(Request $request, $id)
    {
        $club = Club::findOrFail($id);
        $user = Auth::user();

        if (! $club->isMember($user->id)) {
            return response()->json(['message' => 'Not a member'], 400);
        }

        // Creator cannot leave
        $role = $club->getMemberRole($user->id);
        if ($role === 'creator') {
            return response()->json(['message' => 'Creator cannot leave the club. Transfer ownership or delete the club.'], 400);
        }

        $club->members()->detach($user->id);
        $club->decrement('members_count');

        return response()->json(['message' => 'Left successfully', 'is_following' => false]);
    }

    public function members($id)
    {
        $club = Club::findOrFail($id);
        if (! $club->isVisibleTo(Auth::user())) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $members = $club->members()->visible()->with('profile')->select('users.id', 'users.name', 'users.avatar')
            ->withPivot('role')
            ->get()
            ->map(function ($member) {
                return [
                    'id' => $member->id,
                    'name' => $member->name,
                    'avatar_url' => $member->image_url,
                    'role' => $member->pivot->role,
                ];
            });

        return response()->json($members);
    }

    public function categories(Request $request)
    {
        $categories = Club::visibleTo($request->user())->distinct()->pluck('category')->filter();

        return response()->json($categories);
    }
}
