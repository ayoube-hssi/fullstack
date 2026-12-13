<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\EventStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\EventCollection;
use App\Http\Resources\Api\V1\EventResource;
use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class MeEventController extends Controller
{
    /**
     * List the events organized by the authenticated user.
     */
    public function index(Request $request): EventCollection
    {
        /** @var User $user */
        $user = $request->user();

        $perPage = max(1, min((int) $request->integer('per_page', 15), 50));
        $status = (string) $request->query('status', '');
        $search = trim((string) $request->query('q', ''));

        $events = Event::query()
            ->where('organizer_id', $user->id)
            ->with('category')
            ->when(
                in_array($status, array_column(EventStatus::cases(), 'value'), true),
                fn (Builder $query) => $query->where('status', $status),
            )
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $builder) use ($search): void {
                    $builder
                        ->where('title', 'like', "%{$search}%")
                        ->orWhere('location', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('starts_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return new EventCollection($events);
    }

    /**
     * Show one event for its organizer (drafts included).
     */
    public function show(Request $request, Event $event): EventResource
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless(
            $event->organizer_id === $user->id || $user->hasRole('admin'),
            403,
        );

        return new EventResource($event->load(['organizer', 'category']));
    }
}
