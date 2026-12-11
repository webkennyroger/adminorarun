<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Club;
use App\Models\ClubEvent;
use App\Models\ClubEventAttendee;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ClubEventController extends Controller
{
    /** Check-in opens this many hours before the start and closes this many hours after it. */
    private const CHECK_IN_OPENS_HOURS_BEFORE = 1;

    private const CHECK_IN_CLOSES_HOURS_AFTER = 3;

    private const CHECK_IN_MAX_DISTANCE_METERS = 500;

    private const UPCOMING_LIMIT = 50;

    public function index(Club $club): JsonResponse
    {
        $userId = Auth::id();
        $role = $club->getMemberRole($userId);

        if (! $club->is_public && $role === null) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Keep events that already started but are still inside the check-in window.
        $events = $club->events()
            ->where('starts_at', '>=', now()->subHours(self::CHECK_IN_CLOSES_HOURS_AFTER))
            ->withCount('attendees as going_count')
            ->with(['attendees' => fn ($query) => $query->where('user_id', $userId)])
            ->orderBy('starts_at')
            ->limit(self::UPCOMING_LIMIT)
            ->get()
            ->map(fn (ClubEvent $event) => $this->serialize($event, $userId, $role));

        return response()->json([
            'data' => $events,
            'is_member' => $role !== null,
            'can_manage' => $this->isClubManager($role),
        ]);
    }

    /** Nomes de campo e mensagens em português para os erros de validação (o app os mostra). */
    private const VALIDATION_ATTRIBUTES = [
        'title' => 'título',
        'description' => 'descrição',
        'starts_at' => 'data e hora',
        'location_name' => 'local',
        'latitude' => 'latitude',
        'longitude' => 'longitude',
        'distance_km' => 'distância',
        'pace_note' => 'ritmo',
        'lat' => 'latitude',
        'lng' => 'longitude',
    ];

    private const VALIDATION_MESSAGES = [
        'starts_at.after' => 'O treino precisa ser marcado para uma data e hora futuras.',
    ];

    public function store(Request $request, Club $club): JsonResponse
    {
        if (! $this->isClubManager($club->getMemberRole(Auth::id()))) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:120',
            'description' => 'nullable|string|max:2000',
            'starts_at' => 'required|date|after:now',
            'location_name' => 'required|string|max:255',
            'latitude' => 'nullable|required_with:longitude|numeric|between:-90,90',
            'longitude' => 'nullable|required_with:latitude|numeric|between:-180,180',
            'distance_km' => 'nullable|numeric|min:0.1|max:500',
            'pace_note' => 'nullable|string|max:100',
        ], self::VALIDATION_MESSAGES, self::VALIDATION_ATTRIBUTES);

        $event = $club->events()->create([
            ...$validated,
            'starts_at' => $this->parseStartsAt($validated['starts_at']),
            'creator_id' => Auth::id(),
            'status' => ClubEvent::STATUS_SCHEDULED,
        ]);

        $event->loadCount('attendees as going_count');
        $event->setRelation('attendees', collect());

        return response()->json(
            $this->serialize($event, Auth::id(), $club->getMemberRole(Auth::id())),
            201
        );
    }

    public function update(Request $request, ClubEvent $event): JsonResponse
    {
        $club = $event->club;
        if ($club === null) {
            return response()->json(['message' => 'Not found'], 404);
        }

        $userId = Auth::id();
        $role = $club->getMemberRole($userId);
        if (! $this->canManageEvent($event, $userId, $role)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($event->status === ClubEvent::STATUS_CANCELLED) {
            return response()->json(['message' => 'Este treino foi cancelado.'], 422);
        }

        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:120',
            'description' => 'nullable|string|max:2000',
            'starts_at' => 'sometimes|required|date|after:now',
            'location_name' => 'sometimes|required|string|max:255',
            'latitude' => 'nullable|required_with:longitude|numeric|between:-90,90',
            'longitude' => 'nullable|required_with:latitude|numeric|between:-180,180',
            'distance_km' => 'nullable|numeric|min:0.1|max:500',
            'pace_note' => 'nullable|string|max:100',
        ], self::VALIDATION_MESSAGES, self::VALIDATION_ATTRIBUTES);

        if (isset($validated['starts_at'])) {
            $validated['starts_at'] = $this->parseStartsAt($validated['starts_at']);
        }

        $event->update($validated);

        return response()->json($this->freshSerialize($event, $userId, $role));
    }

    public function destroy(ClubEvent $event): JsonResponse
    {
        $club = $event->club;
        if ($club === null) {
            return response()->json(['message' => 'Not found'], 404);
        }

        $userId = Auth::id();
        $role = $club->getMemberRole($userId);
        if (! $this->canManageEvent($event, $userId, $role)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // With confirmed runners the event is kept as cancelled so they can see it.
        if ($event->attendees()->exists()) {
            $event->update(['status' => ClubEvent::STATUS_CANCELLED]);

            return response()->json($this->freshSerialize($event, $userId, $role));
        }

        $event->delete();

        return response()->json(['message' => 'Event deleted successfully']);
    }

    public function rsvp(ClubEvent $event): JsonResponse
    {
        $club = $event->club;
        if ($club === null) {
            return response()->json(['message' => 'Not found'], 404);
        }

        $userId = Auth::id();
        if (! $club->isMember($userId)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $attendee = $event->attendees()->where('user_id', $userId)->first();

        if ($attendee !== null) {
            if ($attendee->status === ClubEventAttendee::STATUS_CHECKED_IN) {
                return response()->json(['message' => 'Você já fez check-in neste treino.'], 422);
            }

            $attendee->delete();
        } else {
            if ($event->status === ClubEvent::STATUS_CANCELLED) {
                return response()->json(['message' => 'Este treino foi cancelado.'], 422);
            }
            if ($event->starts_at->lt(now()->subHours(self::CHECK_IN_CLOSES_HOURS_AFTER))) {
                return response()->json(['message' => 'Este treino já aconteceu.'], 422);
            }

            $event->attendees()->create([
                'user_id' => $userId,
                'status' => ClubEventAttendee::STATUS_GOING,
            ]);
        }

        return response()->json([
            'is_going' => $attendee === null,
            'going_count' => $event->attendees()->count(),
        ]);
    }

    public function checkIn(Request $request, ClubEvent $event): JsonResponse
    {
        if ($event->club === null) {
            return response()->json(['message' => 'Not found'], 404);
        }

        $validated = $request->validate([
            'lat' => 'nullable|required_with:lng|numeric|between:-90,90',
            'lng' => 'nullable|required_with:lat|numeric|between:-180,180',
        ], self::VALIDATION_MESSAGES, self::VALIDATION_ATTRIBUTES);

        $attendee = $event->attendees()->where('user_id', Auth::id())->first();
        if ($attendee === null) {
            return response()->json(['message' => 'Confirme presença antes de fazer check-in.'], 403);
        }

        if ($event->status === ClubEvent::STATUS_CANCELLED) {
            return response()->json(['message' => 'Este treino foi cancelado.'], 422);
        }

        $opensAt = $event->starts_at->copy()->subHours(self::CHECK_IN_OPENS_HOURS_BEFORE);
        $closesAt = $event->starts_at->copy()->addHours(self::CHECK_IN_CLOSES_HOURS_AFTER);
        if (now()->lt($opensAt) || now()->gt($closesAt)) {
            return response()->json(['message' => 'O check-in só abre 1 hora antes e fecha 3 horas depois do início do treino.'], 422);
        }

        // Only verifies the distance when the event has a point and the client sent a position.
        if ($event->latitude !== null && $event->longitude !== null && isset($validated['lat'], $validated['lng'])) {
            $distance = $this->haversineMeters(
                (float) $validated['lat'],
                (float) $validated['lng'],
                $event->latitude,
                $event->longitude,
            );
            if ($distance > self::CHECK_IN_MAX_DISTANCE_METERS) {
                return response()->json(['message' => 'Você está longe do ponto de encontro do treino.'], 422);
            }
        }

        if ($attendee->status !== ClubEventAttendee::STATUS_CHECKED_IN) {
            $attendee->update(['status' => ClubEventAttendee::STATUS_CHECKED_IN]);
        }

        return response()->json([
            'is_going' => true,
            'is_checked_in' => true,
            'going_count' => $event->attendees()->count(),
        ]);
    }

    private function isClubManager(?string $role): bool
    {
        return in_array($role, ['creator', 'admin'], true);
    }

    private function canManageEvent(ClubEvent $event, int $userId, ?string $role): bool
    {
        return $this->isClubManager($role)
            || ($role !== null && $event->creator_id === $userId);
    }

    /** Dates arrive with any offset; the database stores the application timezone. */
    private function parseStartsAt(string $value): Carbon
    {
        return Carbon::parse($value)->setTimezone(config('app.timezone'));
    }

    private function freshSerialize(ClubEvent $event, int $userId, ?string $role): array
    {
        $event = $event->fresh()
            ->loadCount('attendees as going_count')
            ->load(['attendees' => fn ($query) => $query->where('user_id', $userId)]);

        return $this->serialize($event, $userId, $role);
    }

    /** The event must have `going_count` and its attendees filtered to the user already loaded. */
    private function serialize(ClubEvent $event, int $userId, ?string $role): array
    {
        $mine = $event->attendees->firstWhere('user_id', $userId);

        return [
            'id' => $event->id,
            'club_id' => $event->club_id,
            'creator_id' => $event->creator_id,
            'title' => $event->title,
            'description' => $event->description,
            'starts_at' => $event->starts_at,
            'location_name' => $event->location_name,
            'latitude' => $event->latitude,
            'longitude' => $event->longitude,
            'distance_km' => $event->distance_km,
            'pace_note' => $event->pace_note,
            'status' => $event->status,
            'going_count' => (int) $event->going_count,
            'is_going' => $mine !== null,
            'is_checked_in' => $mine?->status === ClubEventAttendee::STATUS_CHECKED_IN,
            'can_manage' => $this->canManageEvent($event, $userId, $role),
        ];
    }

    private function haversineMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadiusMeters = 6371000;

        $latDelta = deg2rad($lat2 - $lat1);
        $lngDelta = deg2rad($lng2 - $lng1);

        $a = sin($latDelta / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($lngDelta / 2) ** 2;

        return $earthRadiusMeters * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
