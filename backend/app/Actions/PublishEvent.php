<?php

namespace App\Actions;

use App\Enums\EventStatus;
use App\Models\Event;

class PublishEvent
{
    public function __construct(private readonly TransitionEventStatus $transitionEventStatus) {}

    public function __invoke(Event $event): Event
    {
        return ($this->transitionEventStatus)($event, EventStatus::Published);
    }
}
