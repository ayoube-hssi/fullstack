<?php

namespace Tests\Unit\Actions;

use App\Actions\CancelRegistration;
use App\Actions\ReconcileCapacity;
use App\Actions\RegisterParticipant;
use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RegistrationActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_participant_creates_confirmed_registration_and_increments_reserved_count(): void
    {
        $event = Event::factory()->create([
            'status' => EventStatus::Published->value,
            'capacity' => 10,
            'reserved_count' => 0,
            'registration_deadline' => now()->addDays(5),
        ]);
        $user = User::factory()->create();

        $registration = (new RegisterParticipant)($event, $user);

        $this->assertSame(RegistrationStatus::Confirmed, $registration->status);
        $this->assertSame(1, $event->fresh()->reserved_count);
    }

    public function test_register_participant_rejects_duplicate_confirmed_registration(): void
    {
        $event = Event::factory()->create([
            'status' => EventStatus::Published->value,
            'capacity' => 10,
            'reserved_count' => 1,
            'registration_deadline' => now()->addDays(5),
        ]);
        $user = User::factory()->create();
        Registration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $user->id,
            'status' => RegistrationStatus::Confirmed->value,
        ]);

        $this->expectException(ValidationException::class);

        (new RegisterParticipant)($event, $user);
    }

    public function test_register_participant_reactivates_cancelled_registration(): void
    {
        $event = Event::factory()->create([
            'status' => EventStatus::Published->value,
            'capacity' => 10,
            'reserved_count' => 0,
            'registration_deadline' => now()->addDays(5),
        ]);
        $user = User::factory()->create();
        $existing = Registration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $user->id,
            'status' => RegistrationStatus::Cancelled->value,
            'cancelled_at' => now()->subDay(),
        ]);

        $registration = (new RegisterParticipant)($event, $user);

        $this->assertSame($existing->id, $registration->id);
        $this->assertSame(RegistrationStatus::Confirmed, $registration->status);
        $this->assertNull($registration->cancelled_at);
        $this->assertSame(1, $event->fresh()->reserved_count);
    }

    public function test_register_participant_rejects_full_event(): void
    {
        $event = Event::factory()->create([
            'status' => EventStatus::Published->value,
            'capacity' => 1,
            'reserved_count' => 1,
            'registration_deadline' => now()->addDays(5),
        ]);
        $user = User::factory()->create();
        $other = User::factory()->create();
        Registration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $other->id,
            'status' => RegistrationStatus::Confirmed->value,
        ]);

        $this->expectException(ValidationException::class);

        (new RegisterParticipant)($event, $user);
    }

    public function test_cancel_registration_sets_status_and_decrements_reserved_count(): void
    {
        $event = Event::factory()->create([
            'status' => EventStatus::Published->value,
            'capacity' => 10,
            'reserved_count' => 1,
            'registration_deadline' => now()->addDays(5),
        ]);
        $registration = Registration::factory()->create([
            'event_id' => $event->id,
            'status' => RegistrationStatus::Confirmed->value,
        ]);

        $cancelled = (new CancelRegistration)($registration, null, 'Empêchement');

        $this->assertSame(RegistrationStatus::Cancelled, $cancelled->status);
        $this->assertSame('Empêchement', $cancelled->cancellation_reason);
        $this->assertSame(0, $event->fresh()->reserved_count);
    }

    public function test_reconcile_capacity_corrects_reserved_count(): void
    {
        $event = Event::factory()->create(['capacity' => 10, 'reserved_count' => 5]);
        User::factory()->count(2)->create()->each(function (User $user) use ($event): void {
            Registration::factory()->create([
                'event_id' => $event->id,
                'user_id' => $user->id,
                'status' => RegistrationStatus::Confirmed->value,
            ]);
        });

        $result = (new ReconcileCapacity)();

        $this->assertSame(1, $result['checked']);
        $this->assertSame(1, $result['corrected']);
        $this->assertSame(2, $event->fresh()->reserved_count);
    }
}
