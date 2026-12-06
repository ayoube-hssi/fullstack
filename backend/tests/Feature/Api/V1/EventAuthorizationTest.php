<?php

namespace Tests\Feature\Api\V1;

use App\Models\Event;
use Tests\Feature\Auth\AuthTestCase;

class EventAuthorizationTest extends AuthTestCase
{
    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        $startsAt = now()->addDays(15);

        return [
            'title' => 'Événement autorisé',
            'description' => 'Une description suffisante.',
            'starts_at' => $startsAt->toIso8601String(),
            'ends_at' => $startsAt->copy()->addHours(2)->toIso8601String(),
            'registration_deadline' => $startsAt->copy()->subDays(2)->toIso8601String(),
            'location' => 'Lyon',
            'capacity' => 50,
        ];
    }

    public function test_a_participant_cannot_create_an_event(): void
    {
        $participant = $this->createUserWithRole('participant');

        $this->actingAs($participant)
            ->postJson('/api/v1/events', $this->payload())
            ->assertForbidden()
            ->assertJsonPath('errors.0.detail', "Vous n'avez pas accès à cette ressource.");

        $this->assertDatabaseCount('events', 0);
    }

    public function test_a_participant_cannot_publish_or_delete_an_event(): void
    {
        $participant = $this->createUserWithRole('participant');
        $event = Event::factory()->create();

        $this->actingAs($participant)
            ->postJson("/api/v1/events/{$event->id}/publish")
            ->assertForbidden();

        $this->actingAs($participant)
            ->deleteJson("/api/v1/events/{$event->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('events', ['id' => $event->id, 'deleted_at' => null]);
    }

    public function test_a_guest_cannot_create_an_event(): void
    {
        $this->postJson('/api/v1/events', $this->payload())
            ->assertUnauthorized()
            ->assertJsonPath('errors.0.detail', 'Authentification requise.');
    }

    public function test_an_unverified_organizer_cannot_create_an_event(): void
    {
        $organizer = $this->createUserWithRole('organisateur', [
            'email_verified_at' => null,
        ]);

        $this->actingAs($organizer)
            ->postJson('/api/v1/events', $this->payload())
            ->assertForbidden()
            ->assertJsonPath(
                'errors.0.detail',
                'Votre adresse e-mail doit être vérifiée avant de gérer un événement.',
            );
    }

    public function test_an_organizer_cannot_update_another_organizers_event(): void
    {
        $owner = $this->createUserWithRole('organisateur');
        $intruder = $this->createUserWithRole('organisateur');
        $event = Event::factory()->create(['organizer_id' => $owner->id]);

        $this->actingAs($intruder)
            ->patchJson("/api/v1/events/{$event->id}", ['title' => 'Détournement'])
            ->assertForbidden();

        $this->assertDatabaseMissing('events', ['id' => $event->id, 'title' => 'Détournement']);
    }

    public function test_an_organizer_cannot_delete_another_organizers_event(): void
    {
        $owner = $this->createUserWithRole('organisateur');
        $intruder = $this->createUserWithRole('organisateur');
        $event = Event::factory()->create(['organizer_id' => $owner->id]);

        $this->actingAs($intruder)
            ->deleteJson("/api/v1/events/{$event->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('events', ['id' => $event->id, 'deleted_at' => null]);
    }

    public function test_an_admin_can_update_another_organizers_future_draft(): void
    {
        $owner = $this->createUserWithRole('organisateur');
        $admin = $this->createAdmin();
        $event = Event::factory()->create(['organizer_id' => $owner->id]);

        $this->actingAs($admin)
            ->patchJson("/api/v1/events/{$event->id}", ['description' => 'Modéré par un administrateur.'])
            ->assertOk()
            ->assertJsonPath('data.attributes.description', 'Modéré par un administrateur.');
    }
}
