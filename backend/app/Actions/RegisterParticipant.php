<?php

namespace App\Actions;

use App\Contracts\CapacityStrategyInterface;
use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegisterParticipant
{
    public function __construct(private readonly CapacityStrategyInterface $capacityStrategy) {}

    public function __invoke(Event $event, User $user): Registration
    {
        return DB::transaction(function () use ($event, $user): Registration {
            $lockedEvent = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();

            $status = $lockedEvent->status;

            if ($status !== EventStatus::Published) {
                throw ValidationException::withMessages([
                    'event' => 'Seuls les événements publiés acceptent des inscriptions.',
                ]);
            }

            if ($lockedEvent->registration_deadline->isPast()) {
                throw ValidationException::withMessages([
                    'event' => "La date limite d'inscription est dépassée.",
                ]);
            }

            $existing = Registration::query()
                ->where('event_id', $lockedEvent->id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if ($existing instanceof Registration && $existing->status === RegistrationStatus::Confirmed) {
                throw ValidationException::withMessages([
                    'event' => 'Vous êtes déjà inscrit à cet événement.',
                ]);
            }

            if (! $this->capacityStrategy->canRegister($lockedEvent)) {
                throw ValidationException::withMessages([
                    'event' => 'Il ne reste plus de place disponible pour cet événement.',
                ]);
            }

            $now = now();

            if ($existing instanceof Registration) {
                $existing->fill([
                    'status' => RegistrationStatus::Confirmed,
                    'registered_at' => $now,
                    'cancelled_at' => null,
                    'cancellation_reason' => null,
                ]);
                $existing->save();
                $registration = $existing;
            } else {
                $registration = Registration::query()->create([
                    'event_id' => $lockedEvent->id,
                    'user_id' => $user->id,
                    'status' => RegistrationStatus::Confirmed,
                    'registered_at' => $now,
                ]);
            }

            $lockedEvent->increment('reserved_count');
            $lockedEvent->refresh();

            return $registration->fresh() ?? $registration;
        });
    }
}
