<?php

namespace App\Jobs;

use App\Models\Registration;
use App\Notifications\RegistrationCancelledNotification;
use App\Notifications\RegistrationConfirmedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendRegistrationMail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 60, 300];

    public function __construct(
        public int $registrationId,
        public string $type,
    ) {
        $this->onQueue('mail');
        $this->afterCommit();
    }

    public function handle(): void
    {
        $registration = Registration::query()->with(['user', 'event'])->find($this->registrationId);

        if (! $registration || ! $registration->user) {
            return;
        }

        $notification = match ($this->type) {
            'confirmed' => new RegistrationConfirmedNotification($registration->id),
            'cancelled' => new RegistrationCancelledNotification($registration->id),
            default => null,
        };

        if ($notification === null) {
            return;
        }

        $registration->user->notifyNow($notification);
    }
}
