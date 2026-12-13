<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MeStatsController extends Controller
{
    /**
     * Dashboard counters, always scoped to the authenticated user.
     */
    public function __invoke(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $upcomingEvents = Event::query()
            ->where('organizer_id', $user->id)
            ->whereIn('status', [EventStatus::Draft->value, EventStatus::Published->value])
            ->where('starts_at', '>=', now())
            ->count();

        $registrationsThisMonth = Registration::query()
            ->where('status', RegistrationStatus::Confirmed)
            ->where('registered_at', '>=', now()->startOfMonth())
            ->whereHas('event', function ($query) use ($user): void {
                $query->where('organizer_id', $user->id);
            })
            ->count();

        $organizedEvents = Event::query()
            ->where('organizer_id', $user->id)
            ->where('status', EventStatus::Published->value)
            ->get(['capacity', 'reserved_count']);

        $averageFillRate = $organizedEvents->isEmpty()
            ? 0.0
            : round($organizedEvents->avg(
                fn (Event $event): float => $event->capacity > 0
                    ? min(1, $event->reserved_count / $event->capacity)
                    : 0.0,
            ) * 100, 1);

        $myUpcomingRegistrations = Registration::query()
            ->where('user_id', $user->id)
            ->where('status', RegistrationStatus::Confirmed)
            ->whereHas('event', function ($query): void {
                $query->where('starts_at', '>=', now());
            })
            ->count();

        return response()->json([
            'data' => [
                'type' => 'stats',
                'id' => (string) $user->id,
                'attributes' => [
                    'upcoming_events' => $upcomingEvents,
                    'registrations_this_month' => $registrationsThisMonth,
                    'average_fill_rate' => $averageFillRate,
                    'my_upcoming_registrations' => $myUpcomingRegistrations,
                ],
            ],
        ]);
    }
}
