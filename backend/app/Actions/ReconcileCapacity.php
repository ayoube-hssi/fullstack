<?php

namespace App\Actions;

use App\Enums\RegistrationStatus;
use App\Models\Event;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class ReconcileCapacity
{
    /**
     * @return array{checked: int, corrected: int}
     */
    public function __invoke(): array
    {
        $corrected = 0;
        $checked = 0;

        Event::query()
            ->select(['id', 'reserved_count'])
            ->withCount([
                'registrations as confirmed_registrations_count' => fn ($query) => $query->where('status', RegistrationStatus::Confirmed->value),
            ])
            ->chunkById(100, function (Collection $events) use (&$corrected, &$checked): void {
                foreach ($events as $event) {
                    $checked++;
                    $confirmed = (int) $event->confirmed_registrations_count;
                    $current = (int) $event->reserved_count;

                    if ($current === $confirmed) {
                        continue;
                    }

                    Log::warning('Incohérence de capacité détectée, correction appliquée.', [
                        'event_id' => $event->id,
                        'reserved_count' => $current,
                        'confirmed_count' => $confirmed,
                    ]);

                    $event->reserved_count = $confirmed;
                    $event->save();
                    $corrected++;
                }
            });

        return [
            'checked' => $checked,
            'corrected' => $corrected,
        ];
    }
}
