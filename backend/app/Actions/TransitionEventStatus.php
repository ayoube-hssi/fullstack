<?php

namespace App\Actions;

use App\Enums\EventStatus;
use App\Models\Event;
use Illuminate\Validation\ValidationException;

class TransitionEventStatus
{
    public function __invoke(Event $event, EventStatus $target): Event
    {
        $current = $event->status;

        if (! $current->canTransitionTo($target)) {
            throw ValidationException::withMessages([
                'status' => sprintf(
                    'Transition de statut invalide : %s → %s.',
                    $current->label(),
                    $target->label(),
                ),
            ])->status(409);
        }

        $event->status = $target;
        $event->save();

        return $event->fresh() ?? $event;
    }
}
