<?php

namespace Tests\Feature\Api\V1;

use App\Models\Category;
use App\Models\Event;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Auth\AuthTestCase;

class EventFilterTest extends AuthTestCase
{
    public function test_the_public_listing_only_exposes_published_events(): void
    {
        Event::factory()->published()->count(2)->create();
        Event::factory()->create(['status' => 'draft']);

        $response = $this->getJson('/api/v1/events');

        $response
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.pagination.total', 2);

        $statuses = collect($response->json('data'))->pluck('attributes.status')->unique()->values()->all();
        $this->assertSame(['published'], $statuses);
    }

    public function test_the_q_parameter_searches_the_title_and_description(): void
    {
        Event::factory()->published()->create([
            'title' => 'Concert Jazz',
            'description' => 'Une soirée improvisée.',
        ]);

        Event::factory()->published()->create([
            'title' => 'Atelier Cuisine',
            'description' => 'Apprendre à cuisiner le jazz ? Non, des pâtes.',
        ]);

        Event::factory()->published()->create([
            'title' => 'Exposition Photo',
            'description' => 'Des images de concerts.',
        ]);

        $this->getJson('/api/v1/events?q=jazz')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/v1/events?q=cuisiner')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_the_category_parameter_filters_by_category_slug(): void
    {
        $music = Category::factory()->create(['nom' => 'Musique', 'slug' => 'musique']);
        $sport = Category::factory()->create(['nom' => 'Sport', 'slug' => 'sport']);

        Event::factory()->published()->count(2)->create(['category_id' => $music->id]);
        Event::factory()->published()->create(['category_id' => $sport->id]);

        $this->getJson('/api/v1/events?category=musique&include=category')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.relationships.category.data.id', (string) $music->id);
    }

    public function test_the_from_and_to_parameters_filter_the_start_date(): void
    {
        $near = now()->addDays(10);
        $far = now()->addDays(40);

        Event::factory()->published()->create([
            'starts_at' => $near,
            'ends_at' => $near->copy()->addHours(3),
            'registration_deadline' => $near->copy()->subDay(),
        ]);

        Event::factory()->published()->create([
            'starts_at' => $far,
            'ends_at' => $far->copy()->addHours(3),
            'registration_deadline' => $far->copy()->subDay(),
        ]);

        $this->getJson('/api/v1/events?from='.now()->addDays(20)->toDateString())
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson('/api/v1/events?to='.now()->addDays(20)->toDateString())
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_the_status_parameter_can_target_cancelled_events(): void
    {
        Event::factory()->published()->create();
        Event::factory()->cancelled()->create();

        $this->getJson('/api/v1/events?status=cancelled')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.attributes.status', 'cancelled');

        $this->getJson('/api/v1/events?status=draft')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_the_per_page_parameter_is_bounded_and_paginated(): void
    {
        Event::factory()->published()->count(3)->create();

        $first = $this->getJson('/api/v1/events?per_page=2');

        $first
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.pagination.per_page', 2)
            ->assertJsonPath('meta.pagination.total', 3)
            ->assertJsonPath('meta.pagination.last_page', 2);

        $this->assertNotNull($first->json('links.next'));

        $this->getJson('/api/v1/events?per_page=2&page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson('/api/v1/events?per_page=500')
            ->assertOk()
            ->assertJsonPath('meta.pagination.per_page', 50);
    }

    public function test_the_sort_parameter_uses_a_whitelist(): void
    {
        Event::factory()->published()->create(['title' => 'Bravo']);
        Event::factory()->published()->create(['title' => 'Alpha']);
        Event::factory()->published()->create(['title' => 'Charlie']);

        $response = $this->getJson('/api/v1/events?sort=title');

        $response->assertOk();
        $titles = collect($response->json('data'))->pluck('attributes.title')->all();
        $this->assertSame(['Alpha', 'Bravo', 'Charlie'], $titles);
    }

    public function test_the_include_parameter_exposes_unique_included_documents(): void
    {
        $organizer = $this->createUserWithRole('organisateur');
        $category = Category::factory()->create();

        Event::factory()->published()->count(2)->create([
            'organizer_id' => $organizer->id,
            'category_id' => $category->id,
        ]);

        $response = $this->getJson('/api/v1/events?include=organizer,category');

        $response
            ->assertOk()
            ->assertJsonCount(2, 'included');

        $documents = collect($response->json('included'))
            ->map(fn (array $document): string => $document['type'].':'.$document['id']);

        $this->assertSame($documents->unique()->count(), $documents->count());
        $this->assertEqualsCanonicalizing(['users', 'categories'], $documents->map(
            fn (string $key): string => explode(':', $key)[0],
        )->all());
    }

    public function test_the_fields_parameter_returns_a_sparse_fieldset(): void
    {
        Event::factory()->published()->create();

        $response = $this->getJson('/api/v1/events?fields[events]=title,starts_at');

        $response->assertOk();

        $attributes = array_keys($response->json('data.0.attributes'));

        $this->assertSame(['title', 'starts_at'], $attributes);
    }

    public function test_serializing_organizers_does_not_grow_the_query_count(): void
    {
        $organizer = $this->createUserWithRole('organisateur');
        $category = Category::factory()->create();

        $attributes = [
            'organizer_id' => $organizer->id,
            'category_id' => $category->id,
        ];

        Event::factory()->published()->create($attributes);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson('/api/v1/events?include=organizer,category')->assertOk();
        $small = count(DB::getQueryLog());

        Event::factory()->published()->count(5)->create($attributes);

        DB::flushQueryLog();
        $this->getJson('/api/v1/events?include=organizer,category')->assertOk();
        $large = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(
            2,
            $large - $small,
            "Expected a stable query count, got {$small} then {$large}.",
        );
    }

    public function test_the_default_sort_is_the_most_recent_start_date_first(): void
    {
        $soon = now()->addDays(5);
        $later = now()->addDays(50);

        Event::factory()->published()->create([
            'starts_at' => $soon,
            'ends_at' => $soon->copy()->addHours(2),
            'registration_deadline' => $soon->copy()->subDay(),
        ]);

        Event::factory()->published()->create([
            'starts_at' => $later,
            'ends_at' => $later->copy()->addHours(2),
            'registration_deadline' => $later->copy()->subDay(),
        ]);

        $response = $this->getJson('/api/v1/events');

        $dates = collect($response->json('data'))->pluck('attributes.starts_at')->all();

        $this->assertSame([$later->toAtomString(), $soon->toAtomString()], $dates);
    }
}
