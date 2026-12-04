<?php

namespace Tests\Unit\Actions;

use App\Actions\CancelRegistration;
use App\Actions\RegisterParticipant;
use App\Actions\UpdateEvent;
use App\Data\EventData;
use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Support\FixedCapacityStrategy;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CoverageActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_cancel_registration_is_noop_when_already_cancelled(): void
    {
        $event = Event::factory()->create(['status' => EventStatus::Published->value, 'reserved_count' => 0]);
        $registration = Registration::factory()->create([
            'event_id' => $event->id,
            'status' => RegistrationStatus::Cancelled->value,
            'cancelled_at' => now()->subDay(),
        ]);

        $result = (new CancelRegistration)($registration);

        $this->assertSame(RegistrationStatus::Cancelled, $result->status);
        $this->assertSame(0, $event->fresh()->reserved_count);
    }

    public function test_cancel_registration_rejects_completed_event(): void
    {
        $event = Event::factory()->create(['status' => EventStatus::Completed->value, 'reserved_count' => 1]);
        $registration = Registration::factory()->create([
            'event_id' => $event->id,
            'status' => RegistrationStatus::Confirmed->value,
        ]);

        $this->expectException(ValidationException::class);

        (new CancelRegistration)($registration);
    }

    public function test_register_participant_rejects_unpublished_event(): void
    {
        $event = Event::factory()->create([
            'status' => EventStatus::Draft->value,
            'capacity' => 10,
            'reserved_count' => 0,
            'registration_deadline' => now()->addDays(5),
        ]);
        $user = User::factory()->create();

        $this->expectException(ValidationException::class);

        (new RegisterParticipant(new FixedCapacityStrategy))($event, $user);
    }

    public function test_register_participant_rejects_passed_deadline(): void
    {
        $event = Event::factory()->create([
            'status' => EventStatus::Published->value,
            'capacity' => 10,
            'reserved_count' => 0,
            'registration_deadline' => now()->subDay(),
        ]);
        $user = User::factory()->create();

        $this->expectException(ValidationException::class);

        (new RegisterParticipant(new FixedCapacityStrategy))($event, $user);
    }

    public function test_update_event_keeps_slug_when_title_unchanged(): void
    {
        $event = Event::factory()->create([
            'title' => 'Titre',
            'slug' => 'titre-fixe',
            'status' => EventStatus::Draft->value,
        ]);

        $start = CarbonImmutable::now()->addDays(10)->setTime(18, 0);
        $data = new EventData(
            title: 'Titre',
            description: 'Nouvelle description',
            startsAt: $start,
            endsAt: $start->addHours(2),
            registrationDeadline: $start->subDays(2),
            location: 'Paris',
            capacity: 20,
            categoryId: $event->category_id,
        );

        $updated = (new UpdateEvent)($event, $data);

        $this->assertSame('titre-fixe', $updated->slug);
        $this->assertSame('Nouvelle description', $updated->description);
    }
}
