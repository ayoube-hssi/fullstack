<?php

namespace Tests\Feature\Api\V1;

use App\Jobs\SendEventReminder;
use App\Jobs\SendRegistrationMail;
use App\Models\Event;
use App\Models\Registration;
use App\Notifications\EventReminderNotification;
use App\Notifications\RegistrationCancelledNotification;
use App\Notifications\RegistrationConfirmedNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Notification;
use Tests\Feature\Auth\AuthTestCase;

class RegistrationNotificationTest extends AuthTestCase
{
    public function test_registration_dispatches_confirmation_job_after_commit(): void
    {
        Bus::fake();

        $participant = $this->createUserWithRole('participant');
        $event = Event::factory()->published()->create([
            'capacity' => 10,
            'reserved_count' => 0,
            'registration_deadline' => now()->addDays(3),
            'starts_at' => now()->addDays(5),
            'ends_at' => now()->addDays(5)->addHours(2),
        ]);

        $this->actingAs($participant)
            ->postJson("/api/v1/events/{$event->id}/registrations")
            ->assertCreated();

        $registration = Registration::query()->firstOrFail();

        Bus::assertDispatched(SendRegistrationMail::class, function (SendRegistrationMail $job) use ($registration): bool {
            return $job->registrationId === $registration->id
                && $job->type === 'confirmed'
                && $job->queue === 'mail'
                && $job->afterCommit === true
                && $job->tries === 3;
        });
    }

    public function test_cancellation_dispatches_cancellation_job_after_commit(): void
    {
        Bus::fake();

        $participant = $this->createUserWithRole('participant');
        $event = Event::factory()->published()->create([
            'capacity' => 10,
            'reserved_count' => 0,
            'registration_deadline' => now()->addDays(3),
        ]);

        $this->actingAs($participant)->postJson("/api/v1/events/{$event->id}/registrations")->assertCreated();
        $registration = Registration::query()->firstOrFail();
        Bus::fake(); // reset to only observe cancellation

        $this->actingAs($participant)
            ->deleteJson("/api/v1/registrations/{$registration->id}", ['reason' => 'Empêchement'])
            ->assertOk();

        Bus::assertDispatched(SendRegistrationMail::class, function (SendRegistrationMail $job) use ($registration): bool {
            return $job->registrationId === $registration->id
                && $job->type === 'cancelled'
                && $job->queue === 'mail'
                && $job->afterCommit === true;
        });
    }

    public function test_no_mail_is_sent_when_registration_transaction_fails(): void
    {
        Bus::fake();

        $participant = $this->createUserWithRole('participant');
        $existing = $this->createUserWithRole('participant');
        $event = Event::factory()->published()->create([
            'capacity' => 1,
            'reserved_count' => 1,
            'registration_deadline' => now()->addDays(3),
        ]);
        Registration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $existing->id,
            'status' => 'confirmed',
        ]);

        $this->actingAs($participant)
            ->postJson("/api/v1/events/{$event->id}/registrations")
            ->assertStatus(409);

        Bus::assertNotDispatched(SendRegistrationMail::class);
        $this->assertDatabaseMissing('registrations', [
            'event_id' => $event->id,
            'user_id' => $participant->id,
        ]);
    }

    public function test_confirmation_mail_contains_title_and_french_date(): void
    {
        Carbon::setLocale('fr');

        $participant = $this->createUserWithRole('participant', ['name' => 'Alice Martin']);
        $event = Event::factory()->published()->create([
            'title' => 'Atelier Laravel',
            'location' => 'Salle Atlas',
            'starts_at' => Carbon::parse('2026-12-10 14:30:00'),
            'ends_at' => Carbon::parse('2026-12-10 16:30:00'),
            'registration_deadline' => now()->addDays(3),
            'capacity' => 10,
            'reserved_count' => 0,
        ]);
        $registration = Registration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $participant->id,
            'status' => 'confirmed',
        ]);

        $mail = (new RegistrationConfirmedNotification($registration->id))->toMail($participant);
        $rendered = $mail->render();

        $this->assertSame('Inscription confirmée : Atelier Laravel', $mail->subject);
        $this->assertStringContainsString('Atelier Laravel', $rendered);
        $this->assertStringContainsString('jeudi 10 décembre 2026 à 14h30', $rendered);
        $this->assertStringContainsString('Salle Atlas', $rendered);
    }

    public function test_cancellation_mail_contains_title_french_date_and_reason(): void
    {
        Carbon::setLocale('fr');

        $participant = $this->createUserWithRole('participant', ['name' => 'Alice Martin']);
        $event = Event::factory()->published()->create([
            'title' => 'Atelier Laravel',
            'location' => 'Salle Atlas',
            'starts_at' => Carbon::parse('2026-12-10 14:30:00'),
            'ends_at' => Carbon::parse('2026-12-10 16:30:00'),
            'registration_deadline' => now()->addDays(3),
            'capacity' => 10,
            'reserved_count' => 0,
        ]);
        $registration = Registration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $participant->id,
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancellation_reason' => 'Empêchement personnel',
        ]);

        $mail = (new RegistrationCancelledNotification($registration->id))->toMail($participant);
        $rendered = $mail->render();

        $this->assertSame('Inscription annulée : Atelier Laravel', $mail->subject);
        $this->assertStringContainsString('Atelier Laravel', $rendered);
        $this->assertStringContainsString('jeudi 10 décembre 2026 à 14h30', $rendered);
        $this->assertStringContainsString('Empêchement personnel', $rendered);
    }

    public function test_reminder_job_notifies_confirmed_participants_for_tomorrow_events_only(): void
    {
        Notification::fake();
        Carbon::setTestNow(Carbon::parse('2026-12-09 09:00:00'));

        $participant = $this->createUserWithRole('participant', ['name' => 'Alice Martin']);
        $cancelledUser = $this->createUserWithRole('participant', ['name' => 'Bruno Durand']);

        $tomorrow = Event::factory()->published()->create([
            'title' => 'Conférence Demain',
            'starts_at' => Carbon::parse('2026-12-10 10:00:00'),
            'ends_at' => Carbon::parse('2026-12-10 12:00:00'),
            'registration_deadline' => now()->addDay(),
        ]);
        $later = Event::factory()->published()->create([
            'title' => 'Conférence Plus Tard',
            'starts_at' => Carbon::parse('2026-12-12 10:00:00'),
            'ends_at' => Carbon::parse('2026-12-12 12:00:00'),
            'registration_deadline' => now()->addDays(2),
        ]);

        Registration::factory()->create(['event_id' => $tomorrow->id, 'user_id' => $participant->id, 'status' => 'confirmed']);
        Registration::factory()->create(['event_id' => $tomorrow->id, 'user_id' => $cancelledUser->id, 'status' => 'cancelled', 'cancelled_at' => now(), 'cancellation_reason' => 'Test']);
        Registration::factory()->create(['event_id' => $later->id, 'user_id' => $participant->id, 'status' => 'confirmed']);

        (new SendEventReminder)->handle();

        Notification::assertSentToTimes($participant, EventReminderNotification::class, 1);
        Notification::assertSentTo($participant, EventReminderNotification::class, function (EventReminderNotification $notification) use ($tomorrow, $participant): bool {
            $mail = $notification->toMail($participant);
            $rendered = $mail->render();

            return $notification->eventId === $tomorrow->id
                && $mail->subject === 'Rappel : Conférence Demain a lieu demain'
                && str_contains($rendered, 'Conférence Demain')
                && str_contains($rendered, 'jeudi 10 décembre 2026 à 10h00');
        });
        Notification::assertNotSentTo($cancelledUser, EventReminderNotification::class);

        Carbon::setTestNow();
    }
}
