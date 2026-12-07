<?php

namespace Tests\Feature\Api\V1;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Registration;
use Illuminate\Support\Carbon;
use Tests\Feature\Auth\AuthTestCase;

class RegistrationApiTest extends AuthTestCase
{
    public function test_participant_can_register_to_published_event(): void
    {
        $organizer = $this->createUserWithRole('organisateur');
        $participant = $this->createUserWithRole('participant');
        $event = Event::factory()->published()->create([
            'organizer_id' => $organizer->id,
            'capacity' => 10,
            'reserved_count' => 0,
            'registration_deadline' => now()->addDays(3),
        ]);

        $response = $this->actingAs($participant)->postJson("/api/v1/events/{$event->id}/registrations");

        $response->assertCreated()
            ->assertJsonPath('data.type', 'registrations')
            ->assertJsonPath('data.attributes.status', RegistrationStatus::Confirmed->value)
            ->assertJsonPath('data.relationships.event.data.id', (string) $event->id)
            ->assertJsonPath('data.relationships.user.data.id', (string) $participant->id);

        $this->assertDatabaseHas('registrations', [
            'event_id' => $event->id,
            'user_id' => $participant->id,
            'status' => RegistrationStatus::Confirmed->value,
        ]);

        $this->assertSame(1, $event->fresh()->reserved_count);
    }

    public function test_duplicate_registration_returns_409(): void
    {
        $participant = $this->createUserWithRole('participant');
        $event = Event::factory()->published()->create([
            'capacity' => 10,
            'reserved_count' => 1,
            'registration_deadline' => now()->addDays(3),
        ]);

        Registration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $participant->id,
            'status' => RegistrationStatus::Confirmed,
        ]);

        $response = $this->actingAs($participant)->postJson("/api/v1/events/{$event->id}/registrations");

        $response->assertStatus(409)
            ->assertJsonPath('errors.0.title', 'Conflit métier.')
            ->assertJsonPath('errors.0.detail', 'Vous êtes déjà inscrit à cet événement.');

        $this->assertSame(1, Registration::query()->where('event_id', $event->id)->where('user_id', $participant->id)->count());
        $this->assertSame(1, $event->fresh()->reserved_count);
    }

    public function test_full_event_returns_409(): void
    {
        $participant = $this->createUserWithRole('participant');
        $event = Event::factory()->published()->create([
            'capacity' => 1,
            'reserved_count' => 1,
            'registration_deadline' => now()->addDays(3),
        ]);

        $alreadyRegistered = $this->createUserWithRole('participant');
        Registration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $alreadyRegistered->id,
            'status' => RegistrationStatus::Confirmed,
        ]);

        $response = $this->actingAs($participant)->postJson("/api/v1/events/{$event->id}/registrations");

        $response->assertStatus(409)
            ->assertJsonPath('errors.0.detail', "Il n'y a plus de places disponibles.");

        $this->assertDatabaseMissing('registrations', [
            'event_id' => $event->id,
            'user_id' => $participant->id,
        ]);
    }

    public function test_registration_after_deadline_returns_409(): void
    {
        $participant = $this->createUserWithRole('participant');
        $event = Event::factory()->published()->create([
            'capacity' => 10,
            'reserved_count' => 0,
            'registration_deadline' => now()->subMinute(),
        ]);

        $response = $this->actingAs($participant)->postJson("/api/v1/events/{$event->id}/registrations");

        $response->assertStatus(409)
            ->assertJsonPath('errors.0.detail', "La date limite d'inscription est dépassée.");
    }

    public function test_cancel_then_re_register_restores_capacity_consistently(): void
    {
        $participant = $this->createUserWithRole('participant');
        $event = Event::factory()->published()->create([
            'capacity' => 1,
            'reserved_count' => 0,
            'registration_deadline' => now()->addDays(3),
        ]);

        $this->actingAs($participant)->postJson("/api/v1/events/{$event->id}/registrations")->assertCreated();
        $registration = Registration::query()->firstOrFail();
        $this->assertSame(1, $event->fresh()->reserved_count);

        $this->actingAs($participant)
            ->deleteJson("/api/v1/registrations/{$registration->id}", ['reason' => 'Empêchement'])
            ->assertOk()
            ->assertJsonPath('data.attributes.status', RegistrationStatus::Cancelled->value)
            ->assertJsonPath('data.attributes.cancellation_reason', 'Empêchement');

        $this->assertSame(0, $event->fresh()->reserved_count);
        $this->assertNotNull($registration->fresh()->cancelled_at);

        $this->actingAs($participant)->postJson("/api/v1/events/{$event->id}/registrations")
            ->assertCreated()
            ->assertJsonPath('data.attributes.status', RegistrationStatus::Confirmed->value);

        $this->assertSame(1, $event->fresh()->reserved_count);
        $this->assertSame(1, Registration::query()->where('event_id', $event->id)->count());
        $this->assertSame(RegistrationStatus::Confirmed, Registration::query()->firstOrFail()->status);
    }

    public function test_non_owner_cannot_cancel_someone_elses_registration(): void
    {
        $owner = $this->createUserWithRole('participant');
        $other = $this->createUserWithRole('participant');
        $event = Event::factory()->published()->create([
            'capacity' => 10,
            'reserved_count' => 1,
            'registration_deadline' => now()->addDays(3),
        ]);
        $registration = Registration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $owner->id,
            'status' => RegistrationStatus::Confirmed,
        ]);

        $this->actingAs($other)
            ->deleteJson("/api/v1/registrations/{$registration->id}")
            ->assertForbidden();

        $this->assertSame(RegistrationStatus::Confirmed, $registration->fresh()->status);
    }

    public function test_organizer_can_list_and_filter_event_registrations(): void
    {
        $organizer = $this->createUserWithRole('organisateur');
        $otherOrganizer = $this->createUserWithRole('organisateur');
        $participantA = $this->createUserWithRole('participant', ['name' => 'Alice Martin', 'email' => 'alice@example.test']);
        $participantB = $this->createUserWithRole('participant', ['name' => 'Bruno Durand', 'email' => 'bruno@example.test']);

        $event = Event::factory()->published()->create(['organizer_id' => $organizer->id, 'capacity' => 20, 'reserved_count' => 1]);
        $otherEvent = Event::factory()->published()->create(['organizer_id' => $otherOrganizer->id]);

        Registration::factory()->create(['event_id' => $event->id, 'user_id' => $participantA->id, 'status' => RegistrationStatus::Confirmed]);
        Registration::factory()->create(['event_id' => $event->id, 'user_id' => $participantB->id, 'status' => RegistrationStatus::Cancelled, 'cancelled_at' => now(), 'cancellation_reason' => 'Test']);
        Registration::factory()->create(['event_id' => $otherEvent->id, 'user_id' => $participantA->id, 'status' => RegistrationStatus::Confirmed]);

        $this->actingAs($organizer)
            ->getJson("/api/v1/events/{$event->id}/registrations?status=confirmed&q=alice")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.attributes.status', RegistrationStatus::Confirmed->value)
            ->assertJsonPath('data.0.relationships.user.data.id', (string) $participantA->id)
            ->assertJsonPath('meta.pagination.total', 1);

        $this->actingAs($otherOrganizer)
            ->getJson("/api/v1/events/{$event->id}/registrations")
            ->assertForbidden();
    }

    public function test_me_registrations_returns_authenticated_users_registrations_with_event_include(): void
    {
        $participant = $this->createUserWithRole('participant');
        $other = $this->createUserWithRole('participant');
        $event = Event::factory()->published()->create(['capacity' => 20, 'reserved_count' => 2, 'registration_deadline' => now()->addDays(5)]);

        Registration::factory()->create(['event_id' => $event->id, 'user_id' => $participant->id, 'status' => RegistrationStatus::Confirmed]);
        Registration::factory()->create(['event_id' => $event->id, 'user_id' => $other->id, 'status' => RegistrationStatus::Confirmed]);

        $response = $this->actingAs($participant)->getJson('/api/v1/me/registrations?include=event');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.relationships.event.data.id', (string) $event->id)
            ->assertJsonPath('included.0.type', 'events')
            ->assertJsonPath('included.0.id', (string) $event->id);
    }

    public function test_export_csv_returns_streamed_file_with_french_headers_and_formula_protection(): void
    {
        $organizer = $this->createUserWithRole('organisateur');
        $event = Event::factory()->published()->create(['organizer_id' => $organizer->id, 'capacity' => 20, 'reserved_count' => 1, 'slug' => 'atelier-csv']);
        $participant = $this->createUserWithRole('participant', ['name' => '=CMD("calc")', 'email' => 'danger@example.test']);
        Registration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $participant->id,
            'status' => RegistrationStatus::Confirmed,
            'registered_at' => Carbon::parse('2026-12-10 10:00:00'),
        ]);

        $response = $this->actingAs($organizer)->get("/api/v1/events/{$event->id}/registrations/export");

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('attachment; filename=inscriptions-atelier-csv.csv', (string) $response->headers->get('content-disposition'));

        $content = $response->streamedContent();
        $this->assertStringContainsString('Nom,E-mail,Statut,"Date d\'inscription","Date d\'annulation","Motif d\'annulation"', $content);
        $this->assertStringContainsString("'=CMD(\"\"calc\"\")", $content);
        $this->assertStringContainsString('Confirmée', $content);
    }

    public function test_cancel_completed_event_is_forbidden_for_participant_but_admin_can_cancel(): void
    {
        $admin = $this->createAdmin();
        $participant = $this->createUserWithRole('participant');
        $event = Event::factory()->published()->create([
            'status' => EventStatus::Completed,
            'capacity' => 10,
            'reserved_count' => 1,
            'starts_at' => now()->subDays(2),
            'ends_at' => now()->subDay(),
            'registration_deadline' => now()->subDays(3),
        ]);
        $registration = Registration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $participant->id,
            'status' => RegistrationStatus::Confirmed,
        ]);

        $this->actingAs($participant)
            ->deleteJson("/api/v1/registrations/{$registration->id}")
            ->assertStatus(409)
            ->assertJsonPath('errors.0.detail', "Impossible d'annuler une inscription pour un événement terminé.");

        $this->actingAs($admin)
            ->deleteJson("/api/v1/registrations/{$registration->id}", ['reason' => 'Exception admin'])
            ->assertOk()
            ->assertJsonPath('data.attributes.status', RegistrationStatus::Cancelled->value);

        $this->assertSame(0, $event->fresh()->reserved_count);
    }
}
