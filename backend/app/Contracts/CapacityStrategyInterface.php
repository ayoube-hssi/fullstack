<?php

namespace App\Contracts;

use App\Models\Event;

interface CapacityStrategyInterface
{
    public function canRegister(Event $event): bool;

    public function remainingPlaces(Event $event): int;
}
