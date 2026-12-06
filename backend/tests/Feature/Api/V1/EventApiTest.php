<?php

namespace Tests\Feature\Api\V1;

use App\Models\Category;
use App\Models\Event;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Feature\Auth\AuthTestCase;

class EventApiTest extends AuthTestCase
{
    /**
     * Build a valid event creation payload.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        $startsAt = now()->addDays(20);

        return array_merge([
            'title' => 'Concert de Noël',
            'description' => 'Un concert festif pour toute la famille.',
            'starts_at' => $startsAt->toIso8601String(),
            'ends_at' => $startsAt->copy()->addHours(3)->toIso8601String(),
            'registration_deadline' => $startsAt->copy()->subDays(5)->toIso8601String(),
            'location' => 'Paris, Salle Pleyel',
            'capacity' => 120,
            'category_id' => null,
        ], $overrides);
    }

    public function test_an_organizer_can_create_an_event_as_a_draft(): void
    {
        $organizer = $this->createUserWithRole('organisateur');
        $category = Category::factory()->create();

        $response = $this->actingAs($organizer)
            ->postJson('/api/v1/events', $this->validPayload([
                'category_id' => $category->id,
            ]));

        $response
            ->assertCreated()
            ->assertJsonPath('data.type', 'events')
            ->assertJsonPath('data.attributes.title', 'Concert de Noël')
            ->assertJsonPath('data.attributes.status', 'draft')
            ->assertJsonPath('data.attributes.status_label', 'Brouillon')
            ->assertJsonPath('data.attributes.cover_path', null)
            ->assertJsonPath('data.relationships.organizer.data.type', 'users')
            ->assertJsonPath('data.relationships.category.data.id', (string) $category->id);

        $this->assertNotEmpty($response->json('data.attributes.slug'));

        $this->assertDatabaseHas('events', [
            'title' => 'Concert de Noël',
            'organizer_id' => $organizer->id,
            'category_id' => $category->id,
            'status' => 'draft',
        ]);
    }

    public function test_event_creation_validation_messages_are_in_french(): void
    {
        $organizer = $this->createUserWithRole('organisateur');

        $response = $this->actingAs($organizer)
            ->postJson('/api/v1/events', []);

        $response
            ->assertStatus(422)
            ->assertHeader('Content-Type', 'application/vnd.api+json')
            ->assertJsonPath('errors.0.title', 'Données invalides.')
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/title');

        $this->assertTrue(
            collect($response->json('errors'))
                ->contains(fn (array $error): bool => str_contains($error['detail'], 'Le champ titre est obligatoire.')),
        );
    }

    public function test_an_organizer_can_publish_then_cancel_their_event(): void
    {
        $organizer = $this->createUserWithRole('organisateur');
        $event = Event::factory()->create(['organizer_id' => $organizer->id]);

        $this->actingAs($organizer)
            ->postJson("/api/v1/events/{$event->id}/publish")
            ->assertOk()
            ->assertJsonPath('data.attributes.status', 'published')
            ->assertJsonPath('data.attributes.status_label', 'Publié');

        $this->actingAs($organizer)
            ->postJson("/api/v1/events/{$event->id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.attributes.status', 'cancelled')
            ->assertJsonPath('data.attributes.status_label', 'Annulé');
    }

    public function test_an_illegal_status_transition_returns_a_409_conflict(): void
    {
        $organizer = $this->createUserWithRole('organisateur');
        $event = Event::factory()->cancelled()->create(['organizer_id' => $organizer->id]);

        $this->actingAs($organizer)
            ->postJson("/api/v1/events/{$event->id}/publish")
            ->assertStatus(409)
            ->assertJsonPath('errors.0.title', 'Conflit métier.')
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/status');

        $this->assertStringContainsString(
            'Transition de statut invalide',
            (string) $this->actingAs($organizer)
                ->postJson("/api/v1/events/{$event->id}/publish")
                ->json('errors.0.detail'),
        );
    }

    public function test_updating_a_draft_title_regenerates_a_unique_slug(): void
    {
        $organizer = $this->createUserWithRole('organisateur');

        Event::factory()->create([
            'title' => 'Concert Unique',
            'slug' => 'concert-unique',
            'organizer_id' => $organizer->id,
        ]);

        $event = Event::factory()->create([
            'title' => 'Autre titre',
            'slug' => 'autre-titre',
            'organizer_id' => $organizer->id,
        ]);

        $this->actingAs($organizer)
            ->patchJson("/api/v1/events/{$event->id}", ['title' => 'Concert Unique'])
            ->assertOk()
            ->assertJsonPath('data.attributes.slug', 'concert-unique-2');

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'slug' => 'concert-unique-2',
        ]);
    }

    public function test_updating_another_field_does_not_change_the_slug(): void
    {
        $organizer = $this->createUserWithRole('organisateur');
        $event = Event::factory()->create([
            'title' => 'Titre Stable',
            'slug' => 'titre-stable',
            'organizer_id' => $organizer->id,
        ]);

        $this->actingAs($organizer)
            ->patchJson("/api/v1/events/{$event->id}", ['description' => 'Une nouvelle description.'])
            ->assertOk()
            ->assertJsonPath('data.attributes.slug', 'titre-stable')
            ->assertJsonPath('data.attributes.description', 'Une nouvelle description.');
    }

    public function test_an_organizer_can_upload_a_private_cover_and_receive_a_signed_url(): void
    {
        Storage::fake('private');

        $organizer = $this->createUserWithRole('organisateur');

        $response = $this->actingAs($organizer)->post(
            '/api/v1/events',
            $this->validPayload([
                'cover' => UploadedFile::fake()->image('cover.jpg', 800, 600),
            ]),
            ['Accept' => 'application/json'],
        );

        $response->assertCreated();

        $coverPath = $response->json('data.attributes.cover_path');
        $coverUrl = $response->json('data.attributes.cover_url');

        $this->assertIsString($coverPath);
        $this->assertStringStartsWith('events/', $coverPath);
        $this->assertStringContainsString('expiration=', (string) $coverUrl);
        Storage::disk('private')->assertExists($coverPath);
    }

    public function test_a_cover_with_an_unsupported_mime_type_is_rejected_in_french(): void
    {
        Storage::fake('private');

        $organizer = $this->createUserWithRole('organisateur');

        $response = $this->actingAs($organizer)->post(
            '/api/v1/events',
            $this->validPayload([
                'cover' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
            ]),
            ['Accept' => 'application/json'],
        );

        $response->assertStatus(422);

        $this->assertTrue(
            collect($response->json('errors'))
                ->contains(fn (array $error): bool => $error['source']['pointer'] === '/data/attributes/cover'),
        );
    }

    public function test_the_public_show_endpoint_exposes_an_event_with_includes(): void
    {
        $organizer = $this->createUserWithRole('organisateur');
        $category = Category::factory()->create();
        $event = Event::factory()->published()->create([
            'organizer_id' => $organizer->id,
            'category_id' => $category->id,
        ]);

        $this->getJson("/api/v1/events/{$event->slug}?include=organizer,category")
            ->assertOk()
            ->assertJsonPath('data.type', 'events')
            ->assertJsonPath('data.attributes.slug', $event->slug)
            ->assertJsonPath('data.relationships.organizer.data.id', (string) $organizer->id)
            ->assertJsonPath('data.relationships.category.data.id', (string) $category->id)
            ->assertJsonPath('included.0.type', 'users')
            ->assertJsonPath('included.1.type', 'categories');
    }

    public function test_a_draft_is_not_visible_through_the_public_show_endpoint(): void
    {
        $event = Event::factory()->create(['status' => 'draft']);

        $this->getJson("/api/v1/events/{$event->slug}")
            ->assertNotFound()
            ->assertJsonPath('errors.0.detail', 'Événement introuvable.');
    }

    public function test_an_organizer_can_soft_delete_their_event(): void
    {
        $organizer = $this->createUserWithRole('organisateur');
        $event = Event::factory()->create(['organizer_id' => $organizer->id]);

        $this->actingAs($organizer)
            ->deleteJson("/api/v1/events/{$event->id}")
            ->assertNoContent();

        $this->assertSoftDeleted('events', ['id' => $event->id]);
    }

    public function test_a_title_that_slugs_to_nothing_falls_back_to_evenement(): void
    {
        $organizer = $this->createUserWithRole('organisateur');

        $this->actingAs($organizer)
            ->postJson('/api/v1/events', $this->validPayload(['title' => '!!!']))
            ->assertCreated()
            ->assertJsonPath('data.attributes.slug', 'evenement');

        $this->assertSame('evenement', Event::query()->where('title', '!!!')->value('slug'));
        $this->assertTrue(Str::slug('!!!') === '');
    }

    public function test_an_organizer_cannot_update_an_event_that_already_took_place(): void
    {
        $organizer = $this->createUserWithRole('organisateur');
        $event = Event::factory()->past()->create(['organizer_id' => $organizer->id]);

        $this->actingAs($organizer)
            ->patchJson("/api/v1/events/{$event->id}", ['description' => 'Trop tard.'])
            ->assertForbidden()
            ->assertJsonPath('errors.0.detail', "Vous n'avez pas accès à cette ressource.");
    }

    public function test_an_organizer_can_update_the_full_set_of_dates_on_a_draft(): void
    {
        $organizer = $this->createUserWithRole('organisateur');
        $event = Event::factory()->create(['organizer_id' => $organizer->id]);

        $startsAt = now()->addDays(40);

        $this->actingAs($organizer)
            ->patchJson("/api/v1/events/{$event->id}", [
                'starts_at' => $startsAt->toIso8601String(),
                'ends_at' => $startsAt->copy()->addHours(2)->toIso8601String(),
                'registration_deadline' => $startsAt->copy()->subDay()->toIso8601String(),
            ])
            ->assertOk();

        $event->refresh();

        $this->assertSame($startsAt->timestamp, $event->starts_at->timestamp);
        $this->assertSame($startsAt->copy()->addHours(2)->timestamp, $event->ends_at->timestamp);
    }
}
