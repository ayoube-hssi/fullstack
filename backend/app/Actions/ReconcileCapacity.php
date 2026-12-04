<?php

namespace App\Actions;

use App\Enums\RegistrationStatus;
use App\Models\Event;
use Illuminate\Support\Collection;

class ReconcileCapacity
{
    /**
     * @return array{checked: int, corrected: int}
     */
    public function __invoke(): array
    {
        $corrected = 0;

        Event::query()
            ->withCount([
                'registrations as confirmed_registrations_count' => fn ($query) => $query->where('status', RegistrationStatus::Confirmed->value),
            ])
            ->chunkById(100, function (Collection $events) use (&$corrected): void {
                foreach ($events as $event) {
                    $confirmed = (int) $event->confirmed_registrations_count;

                    if ((int) $event->reserved_count === $confirmed) {
                        continue;
                    }

                    $event->reserved_count = $confirmed;
                    $event->save();
                    $corrected++;
                }
            });

        return [
            'checked' => Event::query()->count(),
            'corrected' => $corrected,
        ];
    }
}
