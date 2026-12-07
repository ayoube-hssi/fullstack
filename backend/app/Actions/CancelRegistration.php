<?php

namespace App\Actions;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Events\RegistrationCancelled;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CancelRegistration
{
    public function __invoke(Registration $registration, ?User $actor = null, ?string $reason = null): Registration
    {
        $result = DB::transaction(function () use ($registration, $actor, $reason): array {
            $lockedRegistration = Registration::query()->whereKey($registration->id)->lockForUpdate()->firstOrFail();

            if ($lockedRegistration->status === RegistrationStatus::Cancelled) {
                return [$lockedRegistration->load(['event', 'user']), false];
            }

            $lockedEvent = Event::query()->whereKey($lockedRegistration->event_id)->lockForUpdate()->firstOrFail();

            if ($lockedEvent->status === EventStatus::Completed && ! $actor?->hasRole('admin')) {
                throw ValidationException::withMessages([
                    'event' => "Impossible d'annuler une inscription pour un événement terminé.",
                ])->status(409);
            }

            $lockedRegistration->fill([
                'status' => RegistrationStatus::Cancelled,
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ])->save();

            $lockedEvent->forceFill([
                'reserved_count' => Registration::query()
                    ->where('event_id', $lockedEvent->id)
                    ->where('status', RegistrationStatus::Confirmed)
                    ->count(),
            ])->save();

            $fresh = $lockedRegistration->fresh(['event', 'user']) ?? $lockedRegistration->load(['event', 'user']);

            return [$fresh, true];
        });

        [$registration, $cancelled] = $result;

        if ($cancelled) {
            event(new RegistrationCancelled($registration));
        }

        return $registration;
    }
}
