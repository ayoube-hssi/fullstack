<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\CancelRegistration;
use App\Actions\RegisterParticipant;
use App\Enums\RegistrationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CancelRegistrationRequest;
use App\Http\Requests\Api\V1\RegisterRequest;
use App\Http\Resources\Api\V1\RegistrationCollection;
use App\Http\Resources\Api\V1\RegistrationResource;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RegistrationController extends Controller
{
    public function __construct(
        private readonly RegisterParticipant $registerParticipant,
        private readonly CancelRegistration $cancelRegistration,
    ) {}

    /**
     * List registrations for an event (organizer owner/admin).
     */
    public function index(Request $request, Event $event): RegistrationCollection
    {
        Gate::authorize('manageRegistrations', $event);

        $perPage = max(1, min((int) $request->integer('per_page', 15), 50));
        $status = (string) $request->query('status', '');
        $search = trim((string) $request->query('q', ''));

        $registrations = Registration::query()
            ->where('event_id', $event->id)
            ->with(['user', 'event'])
            ->when(
                in_array($status, array_column(RegistrationStatus::cases(), 'value'), true),
                fn (Builder $query) => $query->where('status', $status),
            )
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->whereHas('user', function (Builder $userQuery) use ($search): void {
                    $userQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->latest('registered_at')
            ->paginate($perPage)
            ->withQueryString();

        return new RegistrationCollection($registrations);
    }

    /**
     * Register the authenticated user to a published event.
     */
    public function store(RegisterRequest $request, Event $event): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $registration = ($this->registerParticipant)($event, $user);

        return (new RegistrationResource($registration->load(['event', 'user'])))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * List the authenticated user's registrations.
     */
    public function mine(Request $request): RegistrationCollection
    {
        /** @var User $user */
        $user = $request->user();

        $perPage = max(1, min((int) $request->integer('per_page', 15), 50));

        $registrations = Registration::query()
            ->where('user_id', $user->id)
            ->with(['event.category', 'event.organizer.roles.permissions', 'event.organizer.permissions'])
            ->latest('registered_at')
            ->paginate($perPage)
            ->withQueryString();

        return new RegistrationCollection($registrations);
    }

    /**
     * Cancel a registration.
     */
    public function destroy(CancelRegistrationRequest $request, Registration $registration): RegistrationResource
    {
        /** @var User $actor */
        $actor = $request->user();

        $cancelled = ($this->cancelRegistration)(
            $registration,
            $actor,
            $request->validated('reason'),
        );

        return new RegistrationResource($cancelled->load(['event', 'user']));
    }

    /**
     * Export an event's registrations as a CSV stream.
     */
    public function export(Request $request, Event $event): StreamedResponse
    {
        Gate::authorize('manageRegistrations', $event);

        $fileName = 'inscriptions-'.($event->slug ?: $event->id).'.csv';

        return response()->streamDownload(function () use ($event): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Nom',
                'E-mail',
                'Statut',
                "Date d'inscription",
                "Date d'annulation",
                "Motif d'annulation",
            ]);

            Registration::query()
                ->where('event_id', $event->id)
                ->with('user')
                ->orderBy('id')->chunkById(200, function ($registrations) use ($handle): void {
                    foreach ($registrations as $registration) {
                        fputcsv($handle, [
                            $this->csvSafe($registration->user?->name),
                            $this->csvSafe($registration->user?->email),
                            $registration->status->label(),
                            $registration->registered_at->format('d/m/Y H:i'),
                            $registration->cancelled_at?->format('d/m/Y H:i'),
                            $this->csvSafe($registration->cancellation_reason),
                        ]);
                    }
                }, 'id');

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function csvSafe(?string $value): string
    {
        $value = (string) $value;

        if ($value !== '' && preg_match('/^[=+@\\-]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }
}
