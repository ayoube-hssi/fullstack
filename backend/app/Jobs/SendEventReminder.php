<?php

namespace App\Jobs;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Notifications\EventReminderNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;

class SendEventReminder implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 60, 300];

    public function __construct(public ?string $targetDate = null)
    {
        $this->onQueue('mail');
    }

    public function handle(): void
    {
        $date = $this->targetDate
            ? Carbon::parse($this->targetDate, config('app.timezone'))
            : now()->addDay();

        $events = Event::query()
            ->where('status', EventStatus::Published)
            ->whereDate('starts_at', $date->toDateString())
            ->get();

        foreach ($events as $event) {
            $event->registrations()
                ->where('status', RegistrationStatus::Confirmed)
                ->with('user')
                ->chunkById(100, function ($registrations) use ($event): void {
                    foreach ($registrations as $registration) {
                        if (! $registration->user) {
                            continue;
                        }

                        $registration->user->notifyNow(new EventReminderNotification($event->id));
                    }
                });
        }
    }
}
