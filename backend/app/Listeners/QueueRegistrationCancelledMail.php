<?php

namespace App\Listeners;

use App\Events\RegistrationCancelled;
use App\Jobs\SendRegistrationMail;

class QueueRegistrationCancelledMail
{
    public function handle(RegistrationCancelled $event): void
    {
        SendRegistrationMail::dispatch($event->registration->id, 'cancelled');
    }
}
