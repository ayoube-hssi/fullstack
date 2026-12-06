<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\CancelEvent;
use App\Actions\CreateEvent;
use App\Actions\PublishEvent;
use App\Actions\UpdateEvent;
use App\Contracts\EventRepositoryInterface;
use App\Data\EventData;
use App\Data\EventFilterData;
use App\Enums\EventStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\PublishEventRequest;
use App\Http\Requests\Api\V1\StoreEventRequest;
use App\Http\Requests\Api\V1\UpdateEventRequest;
use App\Http\Resources\Api\V1\EventCollection;
use App\Http\Resources\Api\V1\EventResource;
use App\Models\Event;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class EventController extends Controller
{
    public function __construct(
        private readonly EventRepositoryInterface $events,
        private readonly CreateEvent $createEvent,
        private readonly UpdateEvent $updateEvent,
        private readonly PublishEvent $publishEvent,
        private readonly CancelEvent $cancelEvent,
    ) {}

    /**
     * Display a paginated and filtered list of events.
     */
    public function index(Request $request): EventCollection
    {
        $filters = EventFilterData::fromRequest($request, publicOnly: true);

        return new EventCollection($this->events->paginate($filters));
    }

    /**
     * Display a single event by its slug.
     */
    public function show(Request $request, Event $event): EventResource
    {
        abort_if($event->status === EventStatus::Draft, 404);

        return new EventResource($event->load($this->requestedIncludes($request)));
    }

    /**
     * Store a newly created event for the authenticated organizer.
     */
    public function store(StoreEventRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $payload = $request->validated();
        $payload['cover_path'] = $this->storeCover($request->file('cover'));
        unset($payload['cover']);

        $event = ($this->createEvent)(
            EventData::fromArray($payload),
            $user->id,
        );

        return (new EventResource($event->load(['organizer', 'category'])))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Update an event that is still a draft.
     */
    public function update(UpdateEventRequest $request, Event $event): EventResource
    {
        $payload = array_merge($this->eventAttributes($event), $request->validated());
        unset($payload['cover']);

        $previousCover = $event->cover_path;
        $newCover = $this->storeCover($request->file('cover'));

        if ($newCover !== null) {
            $payload['cover_path'] = $newCover;
        }

        try {
            $updated = ($this->updateEvent)($event, EventData::fromArray($payload));
        } catch (Throwable $exception) {
            if ($newCover !== null) {
                Storage::disk('private')->delete($newCover);
            }

            throw $exception;
        }

        if ($newCover !== null && $previousCover !== null) {
            Storage::disk('private')->delete($previousCover);
        }

        return new EventResource($updated->load(['organizer', 'category']));
    }

    /**
     * Soft delete an event.
     */
    public function destroy(Event $event): Response
    {
        Gate::authorize('delete', $event);

        $event->delete();

        return response()->noContent();
    }

    /**
     * Publish a draft event through the state machine.
     */
    public function publish(PublishEventRequest $request, Event $event): EventResource
    {
        $event = ($this->publishEvent)($event);

        return new EventResource($event->load(['organizer', 'category']));
    }

    /**
     * Cancel an event through the state machine.
     */
    public function cancel(Request $request, Event $event): EventResource
    {
        Gate::authorize('publish', $event);

        $event = ($this->cancelEvent)($event);

        return new EventResource($event->load(['organizer', 'category']));
    }

    /**
     * Keep only the relationships explicitly requested through ?include=.
     *
     * @return array<int, string>
     */
    private function requestedIncludes(Request $request): array
    {
        $include = $request->query('include', '');

        if (! is_string($include) || $include === '') {
            return [];
        }

        $allowed = ['organizer', 'category'];
        $requested = array_values(array_filter(array_map(trim(...), explode(',', $include))));

        return array_values(array_intersect($requested, $allowed));
    }

    /**
     * Store the optional cover on the private disk with a UUID file name.
     */
    private function storeCover(?UploadedFile $file): ?string
    {
        if ($file === null) {
            return null;
        }

        $name = Str::uuid()->toString().'.'.$file->extension();
        $path = $file->storeAs('events', $name, 'private');

        return $path === false ? null : $path;
    }

    /**
     * Current event values, used to build a complete DTO for a partial PATCH.
     *
     * @return array<string, mixed>
     */
    private function eventAttributes(Event $event): array
    {
        return [
            'title' => $event->title,
            'description' => $event->description,
            'starts_at' => $event->starts_at->toIso8601String(),
            'ends_at' => $event->ends_at->toIso8601String(),
            'registration_deadline' => $event->registration_deadline->toIso8601String(),
            'location' => $event->location,
            'capacity' => $event->capacity,
            'category_id' => $event->category_id,
            'cover_path' => $event->cover_path,
        ];
    }
}
