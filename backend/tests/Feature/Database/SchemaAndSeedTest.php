<?php

namespace Tests\Feature\Database;

use App\Models\Category;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchemaAndSeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_dataset_covers_every_business_state(): void
    {
        $this->seed();

        $this->assertSame(34, User::count());
        $this->assertSame(5, Category::count());
        $this->assertSame(20, Event::count());
        $this->assertSame(148, Registration::count());

        $this->assertSame(3, Event::where('status', 'draft')->count());
        $this->assertSame(10, Event::where('status', 'published')->count());
        $this->assertSame(3, Event::where('status', 'cancelled')->count());
        $this->assertSame(4, Event::where('status', 'completed')->count());

        $this->assertSame(142, Registration::where('status', 'confirmed')->count());
        $this->assertSame(6, Registration::where('status', 'cancelled')->count());

        $this->assertGreaterThan(0, Event::whereColumn('reserved_count', '=', 'capacity')->count());
        $this->assertGreaterThan(0, Event::where('starts_at', '<', now())->count());
    }

    public function test_reserved_count_matches_confirmed_registrations(): void
    {
        $this->seed();

        Event::withCount('confirmedRegistrations')->each(function (Event $event): void {
            $this->assertSame(
                $event->reserved_count,
                $event->confirmed_registrations_count,
                "Le nombre de places réservées de « {$event->title} » est incohérent.",
            );
            $this->assertLessThanOrEqual($event->capacity, $event->reserved_count);
        });
    }

    public function test_a_user_cannot_register_twice_for_the_same_event(): void
    {
        $this->seed();

        $registration = Registration::query()->firstOrFail();

        $this->expectException(QueryException::class);

        Registration::factory()->create([
            'event_id' => $registration->event_id,
            'user_id' => $registration->user_id,
            'status' => 'confirmed',
        ]);
    }

    public function test_an_event_requires_an_existing_organizer(): void
    {
        $this->expectException(QueryException::class);

        Event::factory()->create([
            'organizer_id' => 999999,
        ]);
    }
}
