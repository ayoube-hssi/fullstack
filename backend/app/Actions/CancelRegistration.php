<?php

namespace App\Actions;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Registration;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CancelRegistration
{
    public function __invoke(Registration $registration, ?string $reason = null): Registration
    {
        return DB::transaction(function () use ($registration, $reason): Registration {
            $lockedRegistration = Registration::query()->whereKey($registration->id)->lockForUpdate()->firstOrFail();

            if ($lockedRegistration->status === RegistrationStatus::Cancelled) {
                return $lockedRegistration;
            }

            $lockedEvent = Event::query()->whereKey($lockedRegistration->event_id)->lockForUpdate()->firstOrFail();
            $eventStatus = $lockedEvent->status;

            if ($eventStatus === EventStatus::Completed) {
                throw ValidationException::withMessages([
                    'event' => "Impossible d'annuler une inscription pour un événement terminé.",
                ]);
            }

            $lockedRegistration->fill([
                'status' => RegistrationStatus::Cancelled,
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ]);
            $lockedRegistration->save();

            if ($lockedEvent->reserved_count > 0) {
                $lockedEvent->decrement('reserved_count');
            }

            return $lockedRegistration->fresh() ?? $lockedRegistration;
        });
    }
}
