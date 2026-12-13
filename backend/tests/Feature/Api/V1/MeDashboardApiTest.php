<?php

namespace Tests\Feature\Api\V1;

use App\Models\Event;
use App\Models\Registration;
use Tests\Feature\Auth\AuthTestCase;

class MeDashboardApiTest extends AuthTestCase
{
    public function test_organizer_only_sees_his_own_events_drafts_included(): void
    {
        $organizer = $this->createUserWithRole('organisateur');
        $otherOrganizer = $this->createUserWithRole('organisateur');

        $draft = Event::factory()->create(['organizer_id' => $organizer->id, 'title' => 'Mon brouillon']);
        $published = Event::factory()->published()->create(['organizer_id' => $organizer->id, 'title' => 'Mon événement publié']);
        Event::factory()->published()->create(['organizer_id' => $otherOrganizer->id, 'title' => 'Événement concurrent']);

        $response = $this->actingAs($organizer)->getJson('/api/v1/me/events?per_page=50');

        $response
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment(['id' => (string) $draft->id])
            ->assertJsonFragment(['id' => (string) $published->id]);

        $titles = collect($response->json('data'))->pluck('attributes.title')->all();

        $this->assertContains('Mon brouillon', $titles);
        $this->assertContains('Mon événement publié', $titles);
        $this->assertNotContains('Événement concurrent', $titles);
    }

    public function test_organizer_can_open_his_draft_but_a_participant_cannot(): void
    {
        $organizer = $this->createUserWithRole('organisateur');
        $participant = $this->createUserWithRole('participant');
        $event = Event::factory()->create(['organizer_id' => $organizer->id]);

        $this->actingAs($organizer)
            ->getJson("/api/v1/me/events/{$event->id}")
            ->assertOk()
            ->assertJsonPath('data.id', (string) $event->id)
            ->assertJsonPath('data.attributes.status', 'draft');

        $this->actingAs($participant)
            ->getJson("/api/v1/me/events/{$event->id}")
            ->assertForbidden();

        $this->app['auth']->forgetGuards();

        $this->getJson("/api/v1/me/events/{$event->id}")->assertUnauthorized();
    }

    public function test_stats_are_scoped_to_the_authenticated_user(): void
    {
        $organizer = $this->createUserWithRole('organisateur');
        $participant = $this->createUserWithRole('participant');
        $otherOrganizer = $this->createUserWithRole('organisateur');

        $event = Event::factory()->published()->create([
            'organizer_id' => $organizer->id,
            'capacity' => 10,
            'reserved_count' => 3,
            'starts_at' => now()->addDays(10),
        ]);

        Event::factory()->create([
            'organizer_id' => $organizer->id,
            'starts_at' => now()->addDays(20),
        ]);

        Event::factory()->completed()->create([
            'organizer_id' => $organizer->id,
            'starts_at' => now()->subDays(10),
        ]);

        Event::factory()->published()->create([
            'organizer_id' => $otherOrganizer->id,
            'capacity' => 100,
            'reserved_count' => 90,
            'starts_at' => now()->addDays(5),
        ]);

        Registration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $participant->id,
            'status' => 'confirmed',
            'registered_at' => now(),
        ]);

        $response = $this->actingAs($organizer)->getJson('/api/v1/me/stats');

        $response
            ->assertOk()
            ->assertJsonPath('data.type', 'stats')
            ->assertJsonPath('data.attributes.upcoming_events', 2)
            ->assertJsonPath('data.attributes.registrations_this_month', 1)
            ->assertJsonPath('data.attributes.my_upcoming_registrations', 0);

        $this->assertEquals(30, $response->json('data.attributes.average_fill_rate'));

        $participantResponse = $this->actingAs($participant)->getJson('/api/v1/me/stats');

        $participantResponse
            ->assertOk()
            ->assertJsonPath('data.attributes.upcoming_events', 0)
            ->assertJsonPath('data.attributes.my_upcoming_registrations', 1);
    }

    public function test_unauthenticated_user_cannot_read_dashboard_data(): void
    {
        $this->getJson('/api/v1/me/events')->assertUnauthorized();
        $this->getJson('/api/v1/me/stats')->assertUnauthorized();
    }
}
