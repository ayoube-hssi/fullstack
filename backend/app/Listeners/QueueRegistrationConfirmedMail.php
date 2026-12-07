<?php

namespace App\Listeners;

use App\Events\RegistrationConfirmed;
use App\Jobs\SendRegistrationMail;

class QueueRegistrationConfirmedMail
{
    public function handle(RegistrationConfirmed $event): void
    {
        SendRegistrationMail::dispatch($event->registration->id, 'confirmed');
    }
}
