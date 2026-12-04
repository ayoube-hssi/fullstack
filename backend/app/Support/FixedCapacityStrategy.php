<?php

namespace App\Support;

use App\Contracts\CapacityStrategyInterface;
use App\Models\Event;

class FixedCapacityStrategy implements CapacityStrategyInterface
{
    public function canRegister(Event $event): bool
    {
        return $this->remainingPlaces($event) > 0;
    }

    public function remainingPlaces(Event $event): int
    {
        return max(0, $event->capacity - $event->reserved_count);
    }
}
