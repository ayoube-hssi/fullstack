<?php

namespace App\Actions;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Events\RegistrationConfirmed;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegisterParticipant
{
    public function __invoke(Event $event, User $user): Registration
    {
        $registration = DB::transaction(function () use ($event, $user): Registration {
            $lockedEvent = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();

            if ($lockedEvent->status !== EventStatus::Published) {
                throw ValidationException::withMessages([
                    'event' => 'Seuls les événements publiés acceptent des inscriptions.',
                ])->status(409);
            }

            if ($lockedEvent->registration_deadline->isPast()) {
                throw ValidationException::withMessages([
                    'event' => "La date limite d'inscription est dépassée.",
                ])->status(409);
            }

            $existing = Registration::query()
                ->where('event_id', $lockedEvent->id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if ($existing && $existing->status === RegistrationStatus::Confirmed) {
                throw ValidationException::withMessages([
                    'registration' => 'Vous êtes déjà inscrit à cet événement.',
                ])->status(409);
            }

            $confirmedCount = Registration::query()
                ->where('event_id', $lockedEvent->id)
                ->where('status', RegistrationStatus::Confirmed)
                ->count();

            if ($confirmedCount >= $lockedEvent->capacity) {
                throw ValidationException::withMessages([
                    'event' => "Il n'y a plus de places disponibles.",
                ])->status(409);
            }

            if ($existing) {
                $existing->fill([
                    'status' => RegistrationStatus::Confirmed,
                    'registered_at' => now(),
                    'cancelled_at' => null,
                    'cancellation_reason' => null,
                ])->save();
                $registration = $existing;
            } else {
                $registration = Registration::query()->create([
                    'event_id' => $lockedEvent->id,
                    'user_id' => $user->id,
                    'status' => RegistrationStatus::Confirmed,
                    'registered_at' => now(),
                ]);
            }

            $lockedEvent->forceFill([
                'reserved_count' => Registration::query()
                    ->where('event_id', $lockedEvent->id)
                    ->where('status', RegistrationStatus::Confirmed)
                    ->count(),
            ])->save();

            return $registration->fresh(['event', 'user']) ?? $registration;
        });

        event(new RegistrationConfirmed($registration));

        return $registration;
    }
}
