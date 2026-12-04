<?php

namespace Tests\Unit\Actions;

use App\Actions\CancelEvent;
use App\Actions\CreateEvent;
use App\Actions\PublishEvent;
use App\Actions\TransitionEventStatus;
use App\Actions\UpdateEvent;
use App\Data\EventData;
use App\Enums\EventStatus;
use App\Models\Category;
use App\Models\Event;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class EventActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_event_generates_slug_and_sets_defaults(): void
    {
        $organizer = User::factory()->create();
        $category = Category::factory()->create();
        $action = new CreateEvent;

        $event = $action($this->eventData($category->id, title: 'Mon Super Événement'), $organizer->id);

        $this->assertSame('mon-super-evenement', $event->slug);
        $this->assertSame(0, $event->reserved_count);
        $this->assertSame(EventStatus::Draft, $event->status);
        $this->assertSame($organizer->id, $event->organizer_id);
    }

    public function test_create_event_generates_unique_slug(): void
    {
        $organizer = User::factory()->create();
        $category = Category::factory()->create();
        Event::factory()->create(['slug' => 'mon-evenement', 'organizer_id' => $organizer->id, 'category_id' => $category->id]);

        $event = (new CreateEvent)($this->eventData($category->id, title: 'Mon Événement'), $organizer->id);

        $this->assertSame('mon-evenement-2', $event->slug);
    }

    public function test_update_event_updates_draft_and_regenerates_slug(): void
    {
        $event = Event::factory()->create(['title' => 'Ancien titre', 'slug' => 'ancien-titre', 'status' => EventStatus::Draft->value]);

        $updated = (new UpdateEvent)($event, $this->eventData($event->category_id, title: 'Nouveau titre'));

        $this->assertSame('Nouveau titre', $updated->title);
        $this->assertSame('nouveau-titre', $updated->slug);
    }

    public function test_update_event_rejects_non_draft(): void
    {
        $event = Event::factory()->create(['status' => EventStatus::Published->value]);

        $this->expectException(ValidationException::class);

        (new UpdateEvent)($event, $this->eventData($event->category_id, title: 'Titre'));
    }

    public function test_publish_and_cancel_actions_use_state_machine(): void
    {
        $transition = new TransitionEventStatus;
        $event = Event::factory()->create(['status' => EventStatus::Draft->value]);

        $published = (new PublishEvent($transition))($event);
        $this->assertSame(EventStatus::Published, $published->status);

        $cancelled = (new CancelEvent($transition))($published);
        $this->assertSame(EventStatus::Cancelled, $cancelled->status);
    }

    public function test_transition_rejects_illegal_state_change(): void
    {
        $event = Event::factory()->create(['status' => EventStatus::Cancelled->value]);

        $this->expectException(ValidationException::class);

        (new TransitionEventStatus)($event, EventStatus::Published);
    }

    private function eventData(?int $categoryId, string $title = 'Titre'): EventData
    {
        $start = CarbonImmutable::now()->addDays(10)->setTime(18, 0);

        return new EventData(
            title: $title,
            description: 'Description',
            startsAt: $start,
            endsAt: $start->addHours(2),
            registrationDeadline: $start->subDays(2),
            location: 'Lyon',
            capacity: 50,
            categoryId: $categoryId,
            status: EventStatus::Draft,
            coverPath: null,
        );
    }
}
