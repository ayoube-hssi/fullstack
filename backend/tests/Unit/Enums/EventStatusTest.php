<?php

namespace Tests\Unit\Enums;

use App\Enums\EventStatus;
use PHPUnit\Framework\TestCase;

class EventStatusTest extends TestCase
{
    public function test_draft_transitions(): void
    {
        $this->assertSame([EventStatus::Published, EventStatus::Cancelled], EventStatus::Draft->transitionAllowedTo());
    }

    public function test_published_transitions(): void
    {
        $this->assertSame([EventStatus::Cancelled, EventStatus::Completed], EventStatus::Published->transitionAllowedTo());
    }

    public function test_terminal_statuses_have_no_transitions(): void
    {
        $this->assertSame([], EventStatus::Cancelled->transitionAllowedTo());
        $this->assertSame([], EventStatus::Completed->transitionAllowedTo());
    }

    public function test_can_transition_to(): void
    {
        $this->assertTrue(EventStatus::Draft->canTransitionTo(EventStatus::Published));
        $this->assertFalse(EventStatus::Cancelled->canTransitionTo(EventStatus::Published));
    }

    public function test_labels_are_french(): void
    {
        $this->assertSame('Brouillon', EventStatus::Draft->label());
        $this->assertSame('Publié', EventStatus::Published->label());
        $this->assertSame('Annulé', EventStatus::Cancelled->label());
        $this->assertSame('Terminé', EventStatus::Completed->label());
    }
}
