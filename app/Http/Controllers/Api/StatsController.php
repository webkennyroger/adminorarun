<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Challenge;
use App\Models\User;
use App\Support\ContentAccess;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StatsController extends Controller
{
    /**
     * Get user's dashboard statistics
     */
    public function dashboard(Request $request)
    {
        $user = $request->user();
        $today = Carbon::today();
        $startOfMonth = Carbon::now()->startOfMonth();

        // Get today's activities
        $todayActivities = $user->activities()
            ->whereDate('start_time', $today)
            ->get();

        // Calculate today's stats
        $todayDistance = $todayActivities->sum('distance') / 1000; // km
        $todayDuration = $todayActivities->sum('duration'); // seconds
        $todayCalories = $todayActivities->sum('calories');

        // Daily goal (example: 10km)
        $dailyGoal = 10; // km
        $dailyProgress = min(($todayDistance / $dailyGoal) * 100, 100);

        // Get this month's activities
        $monthActivities = $user->activities()
            ->where('start_time', '>=', $startOfMonth)
            ->get();

        // Calculate month stats
        $monthDistance = $monthActivities->sum('distance') / 1000; // km
        $monthDuration = $monthActivities->sum('duration'); // seconds
        $monthCalories = $monthActivities->sum('calories');

        // Calculate average speed
        $avgSpeed = $monthDuration > 0
            ? ($monthDistance / ($monthDuration / 3600))
            : 0;

        // Get calendar data for current month
        $calendarData = $this->getMonthCalendar($user, $startOfMonth);

        // Get conquered challenges count
        $conqueredChallenges = $user->challenges()
            ->wherePivot('status', 'completed')
            ->count();

        return response()->json([
            'success' => true,
            'data' => [
                'daily_goal' => [
                    'progress' => round($dailyProgress, 0),
                    'distance_km' => round($todayDistance, 1),
                    'calories' => round($todayCalories, 0),
                ],
                'stats' => [
                    'distance_km' => round($monthDistance, 1),
                    'time_hours' => round($monthDuration / 3600, 2),
                    'time_formatted' => $this->formatDuration($monthDuration),
                    'speed_kmh' => round($avgSpeed, 1),
                    'calories' => round($monthCalories, 0),
                    'speed_change' => '+1.5', // Mock data
                    'calories_change' => '+12', // Mock data
                ],
                'calendar' => $calendarData,
                'conquered_challenges' => $conqueredChallenges,
            ],
        ]);
    }

    /**
     * Get calendar data for a month
     */
    private function getMonthCalendar($user, $startDate)
    {
        $days = [];
        $today = Carbon::today();
        $startOfWeek = $today->copy()->startOfWeek(Carbon::SUNDAY);

        for ($i = 0; $i < 7; $i++) {
            $date = $startOfWeek->copy()->addDays($i);
            $dayActivities = $user->activities()
                ->whereDate('start_time', $date)
                ->get();

            $days[] = [
                'date' => $date->format('Y-m-d'),
                'day_name' => strtoupper($date->locale('pt_BR')->translatedFormat('D')),
                'day_number' => $date->day,
                'has_activity' => $dayActivities->count() > 0,
                'is_today' => $date->isToday(),
            ];
        }

        return [
            'month' => strtoupper($startDate->locale('pt_BR')->monthName),
            'year' => $startDate->year,
            'days' => $days,
        ];
    }

    /**
     * Get user's active challenges with progress (challenges they have joined)
     */
    public function activeChallenges(Request $request)
    {
        $user = $request->user();

        $challenges = $user->challenges()
            ->wherePivot('status', '!=', 'completed')
            ->where('end_date', '>=', Carbon::today())
            ->with('category')
            ->get()
            ->map(function ($challenge) use ($user) {
                // Calculate progress
                $userProgress = $user->activities()
                    ->where('start_time', '>=', $challenge->start_date)
                    ->where('start_time', '<=', $challenge->end_date->copy()->endOfDay())
                    ->sum('distance') / 1000; // km

                $progress = $challenge->goal_km > 0 ? min(($userProgress / $challenge->goal_km) * 100, 100) : 0;

                return [
                    'id' => $challenge->id,
                    'title' => $challenge->title,
                    'description' => $challenge->description,
                    'goal_km' => $challenge->goal_km,
                    'current_km' => round($userProgress, 1),
                    'progress' => round($progress, 0),
                    'tier' => $this->getTier($progress),
                    'is_featured' => $challenge->is_featured,
                    'end_date' => $challenge->end_date,
                    'time_remaining' => $this->getTimeRemaining($challenge->end_date),
                    'days_remaining' => intdiv($this->getSecondsRemaining($challenge->end_date), 86400),
                    'seconds_remaining' => $this->getSecondsRemaining($challenge->end_date),
                    'image_url' => $this->challengeImageUrl($challenge),
                    'is_joined' => true,
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $challenges,
        ]);
    }

    /**
     * Get all available challenges (even those not joined)
     */
    public function availableChallenges(Request $request)
    {
        $user = $request->user();
        $userChallengeIds = $user->challenges()->pluck('challenges.id')->toArray();

        $challenges = Challenge::where('end_date', '>=', Carbon::today())
            ->with('category')
            ->get()
            ->map(function ($challenge) use ($user, $userChallengeIds) {
                $isJoined = in_array($challenge->id, $userChallengeIds);

                $data = [
                    'id' => $challenge->id,
                    'title' => $challenge->title,
                    'description' => $challenge->description,
                    'goal_km' => $challenge->goal_km,
                    'is_featured' => $challenge->is_featured,
                    'end_date' => $challenge->end_date,
                    'time_remaining' => $this->getTimeRemaining($challenge->end_date),
                    'days_remaining' => intdiv($this->getSecondsRemaining($challenge->end_date), 86400),
                    'seconds_remaining' => $this->getSecondsRemaining($challenge->end_date),
                    'image_url' => $this->challengeImageUrl($challenge),
                    'is_joined' => $isJoined,
                    'category' => $challenge->category ? $challenge->category->name : 'Geral',
                ];

                if ($isJoined) {
                    $userProgress = $user->activities()
                        ->where('start_time', '>=', $challenge->start_date)
                        ->where('start_time', '<=', $challenge->end_date->copy()->endOfDay())
                        ->sum('distance') / 1000; // km

                    $progress = $challenge->goal_km > 0 ? min(($userProgress / $challenge->goal_km) * 100, 100) : 0;
                    $data['current_km'] = round($userProgress, 1);
                    $data['progress'] = round($progress, 0);
                    $data['tier'] = $this->getTier($progress);
                } else {
                    $data['current_km'] = 0;
                    $data['progress'] = 0;
                    $data['tier'] = 'PADRÃO';
                }

                return $data;
            });

        return response()->json([
            'success' => true,
            'data' => $challenges,
        ]);
    }

    /**
     * Join a challenge.
     */
    public function joinChallenge(Request $request, Challenge $challenge): JsonResponse
    {
        $user = $request->user();

        if (! $user->challenges()->where('challenges.id', $challenge->id)->exists()) {
            $user->challenges()->attach($challenge->id, [
                'progress' => 0,
                'status' => 'joined',
            ]);
        }

        return response()->json([
            'success' => true,
            'is_joined' => true,
        ]);
    }

    /**
     * Leave a challenge.
     */
    public function leaveChallenge(Request $request, Challenge $challenge): JsonResponse
    {
        $user = $request->user();

        $user->challenges()->detach($challenge->id);

        return response()->json([
            'success' => true,
            'is_joined' => false,
        ]);
    }

    /**
     * Ranking dos participantes de um desafio, do maior para o menor progresso (km no período do desafio).
     * Contas banidas/suspensas e bloqueios (nos dois sentidos) ficam de fora.
     */
    public function challengeRanking(Request $request, Challenge $challenge): JsonResponse
    {
        $viewer = $request->user();
        $perPage = min(50, max(1, (int) $request->query('per_page', 20)));

        $distance = Activity::query()
            ->selectRaw('COALESCE(SUM(distance), 0)')
            ->whereColumn('activities.user_id', 'users.id')
            ->where('start_time', '>=', $challenge->start_date)
            ->where('start_time', '<=', $challenge->end_date->copy()->endOfDay());

        $participants = User::query()
            ->with('profile')
            ->select('users.*')
            ->selectSub($distance, 'total_distance')
            ->whereIn('users.id', fn ($q) => $q->select('user_id')->from('challenge_user')->where('challenge_id', $challenge->id))
            ->whereNotIn('users.id', ContentAccess::hiddenUserIds())
            ->whereNotIn('users.id', ContentAccess::blockedIds($viewer))
            ->orderByDesc('total_distance')
            ->orderBy('users.id')
            ->paginate($perPage);

        $offset = ($participants->currentPage() - 1) * $participants->perPage();

        return response()->json([
            'success' => true,
            'data' => $participants->getCollection()->values()->map(function ($participant, $index) use ($challenge, $viewer, $offset) {
                $km = $participant->total_distance / 1000;

                return [
                    'rank' => $offset + $index + 1,
                    'id' => $participant->id,
                    'name' => $participant->name,
                    'avatar' => $participant->image_url,
                    'current_km' => round($km, 1),
                    'progress' => $challenge->goal_km > 0 ? round(min(($km / $challenge->goal_km) * 100, 100), 0) : 0,
                    'is_me' => $participant->id === $viewer->id,
                ];
            }),
            'pagination' => [
                'current_page' => $participants->currentPage(),
                'last_page' => $participants->lastPage(),
                'per_page' => $participants->perPage(),
                'total' => $participants->total(),
            ],
        ]);
    }

    /**
     * Get user's tier/level information
     */
    public function userTier(Request $request)
    {
        $user = $request->user();

        // Calculate total activities count
        $totalActivities = $user->activities()->count();

        // Determine tier based on activities
        $tier = $this->calculateTier($totalActivities);

        return response()->json([
            'success' => true,
            'data' => [
                'current_tier' => $tier['current'],
                'next_tier' => $tier['next'],
                // Temporada = mês corrente (a classificação do dashboard também é mensal).
                'season' => Carbon::now()->format('m'),
                'season_year' => Carbon::now()->year,
                'total_activities' => $totalActivities,
                'tiers' => [
                    ['name' => 'BRONZE', 'unlocked' => $totalActivities >= 10],
                    ['name' => 'PRATA', 'unlocked' => $totalActivities >= 25],
                    ['name' => 'OURO', 'unlocked' => $totalActivities >= 50],
                    ['name' => 'PLATINA', 'unlocked' => $totalActivities >= 100],
                ],
            ],
        ]);
    }

    /**
     * Calculate user tier based on activities
     */
    private function calculateTier($count)
    {
        if ($count >= 100) {
            return ['current' => 'PLATINA', 'next' => null];
        } elseif ($count >= 50) {
            return ['current' => 'OURO', 'next' => 'PLATINA'];
        } elseif ($count >= 25) {
            return ['current' => 'PRATA', 'next' => 'OURO'];
        } elseif ($count >= 10) {
            return ['current' => 'BRONZE', 'next' => 'PRATA'];
        }

        return ['current' => null, 'next' => 'BRONZE'];
    }

    /**
     * Get tier based on progress percentage
     */
    private function getTier($progress)
    {
        if ($progress >= 70) {
            return 'ATIVO';
        }
        if ($progress >= 50) {
            return 'NÍVEL OURO';
        }

        return 'PADRÃO';
    }

    /**
     * Format duration in seconds to HH:MM:SS
     */
    private function formatDuration($seconds)
    {
        $hours = floor($seconds / 3600);
        $minutes = floor(($seconds % 3600) / 60);

        return sprintf('%02d:%02d', $hours, $minutes);
    }

    /**
     * Get time remaining until the end of the challenge's last day.
     * Formato: "17d 04:46:31" (com dias) ou "04:46:31" (menos de 1 dia).
     */
    private function getTimeRemaining($endDate)
    {
        $seconds = $this->getSecondsRemaining($endDate);
        $days = intdiv($seconds, 86400);
        $clock = sprintf('%02d:%02d:%02d', intdiv($seconds % 86400, 3600), intdiv($seconds % 3600, 60), $seconds % 60);

        return $days > 0 ? "{$days}d {$clock}" : $clock;
    }

    /**
     * Seconds until the end of the end date's day (0 when already finished).
     */
    private function getSecondsRemaining($endDate): int
    {
        $end = Carbon::parse($endDate)->endOfDay();

        return max(0, $end->getTimestamp() - Carbon::now()->getTimestamp());
    }

    /**
     * Absolute URL of the challenge image, or null when it has none.
     */
    private function challengeImageUrl(Challenge $challenge): ?string
    {
        return $challenge->image ? asset('storage/'.$challenge->image) : null;
    }
}
