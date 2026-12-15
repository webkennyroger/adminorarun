<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Profile;
use App\Models\User;
use App\Services\ActivityImport\TrackMetrics;
use App\Support\ContentAccess;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class UserController extends Controller
{
    /**
     * Get suggested users to follow.
     */
    public function suggested(Request $request)
    {
        $user = $request->user();

        // Get IDs of users already followed
        $followingIds = $user->following()->pluck('following_id')->toArray();

        // Suggest users not followed and not the current user (nem bloqueios nos dois sentidos)
        $suggested = User::whereNotIn('id', $followingIds)
            ->whereNotIn('id', ContentAccess::blockedIds($user))
            ->visible()
            ->where('id', '!=', $user->id)
            ->with('profile')
            ->limit(10)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $suggested->map(function ($u) {
                return [
                    'id' => $u->id,
                    'name' => $u->name,
                    'nickname' => $u->profile?->nickname ?? $u->id,
                    'avatar' => $u->image_url,
                    'status' => 'Em destaque', // Label from UI
                    'city' => $u->profile?->city ?? 'Brasil',
                ];
            }),
        ]);
    }

    /**
     * Get the list of users the current user is following.
     */
    public function following(Request $request)
    {
        $user = $request->user();

        $following = $user->following()
            ->visible()
            ->with(['profile'])
            ->get();

        return response()->json([
            'success' => true,
            'data' => $following->map(function ($u) {
                return [
                    'id' => $u->id,
                    'name' => $u->name,
                    'nickname' => $u->profile?->nickname ?? $u->id,
                    'avatar' => $u->image_url,
                    'city' => $u->profile?->city ?? 'Brasil',
                ];
            }),
        ]);
    }

    /**
     * Follow/Unfollow a user.
     */
    public function toggleFollow(Request $request, $id)
    {
        $user = $request->user();
        $userToFollow = User::findOrFail($id);

        if ($user->id === $userToFollow->id) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot follow yourself',
            ], 400);
        }

        if ($user->following()->where('following_id', $userToFollow->id)->exists()) {
            $user->following()->detach($userToFollow->id);
            $isFollowing = false;
        } else {
            // Conta banida/suspensa/inativa não existe para os outros (mesmo 404 do perfil).
            if (ContentAccess::isHidden($userToFollow, $user)) {
                return response()->json(['success' => false, 'message' => 'Not found'], 404);
            }
            // Não é possível seguir quem bloqueou o usuário nem quem ele bloqueou.
            if (ContentAccess::blockedBetween($user, $userToFollow->id)) {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
            }
            $user->following()->attach($userToFollow->id);
            $isFollowing = true;
        }

        return response()->json([
            'success' => true,
            'is_following' => $isFollowing,
        ]);
    }

    public function toggleBlock(Request $request, $id)
    {
        $user = $request->user();
        $userToBlock = User::findOrFail($id);

        if ($user->id === $userToBlock->id) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot block yourself',
            ], 400);
        }

        if ($user->blockedUsers()->where('blocked_user_id', $userToBlock->id)->exists()) {
            $user->blockedUsers()->detach($userToBlock->id);
            $isBlocked = false;
        } else {
            $user->blockedUsers()->attach($userToBlock->id);
            $isBlocked = true;
        }

        return response()->json([
            'success' => true,
            'is_blocked' => $isBlocked,
        ]);
    }

    /**
     * Get user profile details and their activities.
     */
    public function profile(Request $request, $id)
    {
        $currentUser = $request->user();
        $user = User::with(['profile'])->findOrFail($id);

        // Bloqueio nos dois sentidos: o perfil some (404, sem revelar o bloqueio). Admin pode ver (moderação).
        // Conta banida/suspensa/inativa também some, exceto para admin/gerente.
        if (ContentAccess::isHidden($user, $currentUser)
            || (! $currentUser->isAdmin() && ContentAccess::blockedBetween($currentUser, $user->id))) {
            return response()->json(['success' => false, 'message' => 'Not found'], 404);
        }

        // Só entram as atividades que a privacidade permite a quem está vendo.
        $visiblePrivacies = ContentAccess::visiblePrivacies($currentUser, $user->id);

        $activities = $user->activities()
            ->when($visiblePrivacies !== null, fn ($q) => $q->where(fn ($q) => $q->whereNull('privacy')->orWhereIn('privacy', $visiblePrivacies)))
            ->with(['likes', 'user.profile'])
            ->latest('start_time')
            ->limit(20)
            ->get();

        // Calcula estatísticas da semana corrente (segunda a domingo)
        $weeklyStats = $this->getWeeklyStats($user);

        // Busca troféus/achievements
        $achievements = $this->getAchievements($user);

        $activityController = new ActivityController;

        return response()->json([
            'success' => true,
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'nickname' => $user->profile->nickname ?? $user->id,
                    'avatar' => $user->image_url,
                    'cover_url' => $user->profile?->cover_image ? asset('storage/'.$user->profile->cover_image) : '',
                    'city' => $user->profile->city ?? 'Brasil',
                    'surname' => $user->profile->last_name ?? '',
                    'bio' => $user->profile->bio ?? '',
                    'is_following' => $currentUser->following()->where('following_id', $user->id)->exists(),
                    'is_pro' => ! in_array($user->profile?->plan, [null, '', 'free'], true),
                ],
                'stats' => [
                    'activities_count' => $user->activities()->count(),
                    'followers_count' => $user->followers()->count(),
                    'following_count' => $user->following()->count(),
                    // A coluna `distance` guarda metros.
                    'total_distance_km' => round(($user->activities()->sum('distance') ?? 0) / 1000, 2),
                    'total_time_seconds' => $user->activities()->sum('duration') ?? 0,
                ],
                'weekly_stats' => $weeklyStats,
                'achievements' => $achievements,
                'activities' => $activities->map(function ($activity) use ($currentUser, $activityController) {
                    return $activityController->formatActivity($activity, $currentUser);
                }),
            ],
        ]);
    }

    /**
     * Calcula estatísticas da semana corrente (segunda a domingo).
     * Cada item de `daily_data` traz `day` (0 = segunda ... 6 = domingo) e `date` (Y-m-d).
     */
    private function getWeeklyStats($user)
    {
        $startOfWeek = Carbon::now()->startOfWeek(Carbon::MONDAY);
        $endOfWeek = $startOfWeek->copy()->endOfWeek(Carbon::SUNDAY);

        $activities = $user->activities()
            ->whereBetween('start_time', [$startOfWeek, $endOfWeek])
            ->get();

        $totalDistance = $activities->sum('distance') ?? 0;
        $totalDuration = $activities->sum('duration') ?? 0; // segundos
        $totalElevation = $activities->sum(fn ($a) => $this->elevationGain($a));

        // Agrupa por dia da semana
        $dailyData = [];
        for ($i = 0; $i < 7; $i++) {
            $day = $startOfWeek->copy()->addDays($i);
            $dayActivities = $activities->filter(function ($a) use ($day) {
                return Carbon::parse($a->start_time)->format('Y-m-d') === $day->format('Y-m-d');
            });

            $dailyData[] = [
                'day' => $i,
                'date' => $day->format('Y-m-d'),
                'day_name' => strtoupper($day->format('D')),
                'distance' => round($dayActivities->sum('distance') / 1000, 2), // km
                'count' => $dayActivities->count(),
            ];
        }

        return [
            'period' => 'week',
            'total_distance_km' => round($totalDistance / 1000, 2),
            'total_time_hours' => round($totalDuration / 3600, 2),
            'total_time_formatted' => $this->formatSeconds($totalDuration),
            'total_elevation_m' => round($totalElevation),
            'daily_data' => $dailyData,
            'activities_count' => $activities->count(),
        ];
    }

    /**
     * Ganho de elevação (m) a partir da altitude (`alt`) dos pontos da rota; 0 sem altitude.
     */
    private function elevationGain($activity): float
    {
        $points = $activity->polylines;
        if (is_array($points) && isset($points['points'])) {
            $points = $points['points'];
        }
        if (! is_array($points)) {
            return 0.0;
        }

        $track = [];
        foreach ($points as $point) {
            if (! is_array($point)) {
                continue;
            }
            $alt = $point['alt'] ?? $point['ele'] ?? null;
            $track[] = ['ele' => is_numeric($alt) ? (float) $alt : null];
        }

        return TrackMetrics::elevationGain($track) ?? 0.0;
    }

    /**
     * Obtém achievements/troféus do usuário (marcos de quantidade de atividades).
     */
    private function getAchievements($user)
    {
        $total = $user->activities()->count();
        $milestones = [10 => 'blue', 25 => 'blue', 40 => 'green', 50 => 'yellow', 75 => 'green', 100 => 'yellow'];

        $achievements = [];
        $id = 1;
        foreach ($milestones as $count => $color) {
            $unlocked = $total >= $count;
            $achievements[] = [
                'id' => $id++,
                'name' => (string) $count,
                'label' => 'ATIVIDADES',
                'title' => $count.' atividades',
                'description' => $unlocked
                    ? "Concluiu {$count} atividades"
                    : "Conclua {$count} atividades para desbloquear",
                'color' => $unlocked ? $color : 'gray',
                'unlocked' => $unlocked,
                'locked' => ! $unlocked,
            ];
        }

        return [
            'total_count' => $total,
            'unlocked_count' => count(array_filter($achievements, fn ($a) => $a['unlocked'])),
            'achievements' => $achievements,
        ];
    }

    /**
     * Update user profile.
     */
    public function updateProfile(Request $request)
    {
        $user = $request->user()->load('profile');

        $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:users,email,'.$user->id,
            'image' => 'nullable|image|max:10240', // 10MB max
            'cover_image' => 'nullable|image|max:10240', // 10MB max
            'nickname' => 'sometimes|string|max:30|alpha_dash|unique:profiles,nickname,'.$user->id.',user_id',
            'bio' => 'nullable|string|max:500',
        ]);

        if ($request->has('name')) {
            $user->name = $request->name;
        }
        if ($request->has('email')) {
            $user->email = $request->email;
        }
        $user->save();

        // Update or create profile
        $profile = $user->profile ?? new Profile(['user_id' => $user->id]);

        if ($request->has('surname')) {
            $profile->last_name = $request->surname;
        }
        if ($request->has('last_name')) {
            $profile->last_name = $request->last_name;
        } // Support both
        if ($request->has('phone')) {
            $profile->phone = $request->phone;
        }
        if ($request->has('location')) {
            $profile->city = $request->location;
        }
        if ($request->has('city')) {
            $profile->city = $request->city;
        } // Support both
        if ($request->has('nickname')) {
            $profile->nickname = $request->nickname;
        }
        if ($request->has('bio')) {
            $profile->bio = $request->bio;
        }
        if ($request->has('gender')) {
            $profile->gender = $request->gender;
        }
        if ($request->has('birth_date')) {
            $profile->birth_date = $request->birth_date;
        }
        if ($request->has('height')) {
            $profile->height = $request->height;
        }
        if ($request->has('weight')) {
            $profile->weight = $request->weight;
        }
        if ($request->has('settings')) {
            $currentSettings = $profile->settings ?? [];
            $newSettings = is_string($request->settings) ? json_decode($request->settings, true) : $request->settings;
            $profile->settings = array_merge($currentSettings, $newSettings);
        }

        // Handle Image Upload
        if ($request->hasFile('image')) {
            // Delete old image if exists
            if ($profile->image) {
                Storage::disk('public')->delete($profile->image);
            }

            $path = $request->file('image')->store('profiles', 'public');
            $profile->image = $path;
        }

        // Handle Cover Image Upload
        if ($request->hasFile('cover_image')) {
            // Delete old image if exists
            if ($profile->cover_image) {
                Storage::disk('public')->delete($profile->cover_image);
            }

            $path = $request->file('cover_image')->store('covers', 'public');
            $profile->cover_image = $path;
        }

        $profile->save();

        return response()->json([
            'success' => true,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'avatar_url' => $user->image_url,
                'cover_url' => $user->cover_url, // Return cover URL
                'profile' => $profile,
            ],
            'message' => 'Profile updated successfully',
        ]);
    }

    /**
     * Formata segundos em formato legível (HhMm).
     */
    private function formatSeconds($seconds)
    {
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        return sprintf('%dh %dm', $hours, $minutes);
    }
}
