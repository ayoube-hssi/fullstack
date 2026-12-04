<?php

namespace Tests\Unit\Enums;

use App\Enums\RegistrationStatus;
use PHPUnit\Framework\TestCase;

class RegistrationStatusTest extends TestCase
{
    public function test_confirmed_can_be_cancelled(): void
    {
        $this->assertSame([RegistrationStatus::Cancelled], RegistrationStatus::Confirmed->transitionAllowedTo());
    }

    public function test_cancelled_can_be_reactivated(): void
    {
        $this->assertSame([RegistrationStatus::Confirmed], RegistrationStatus::Cancelled->transitionAllowedTo());
    }

    public function test_waitlisted_transitions(): void
    {
        $this->assertSame(
            [RegistrationStatus::Confirmed, RegistrationStatus::Cancelled],
            RegistrationStatus::Waitlisted->transitionAllowedTo(),
        );
    }

    public function test_labels_are_french(): void
    {
        $this->assertSame('Confirmée', RegistrationStatus::Confirmed->label());
        $this->assertSame('Annulée', RegistrationStatus::Cancelled->label());
        $this->assertSame("En liste d'attente", RegistrationStatus::Waitlisted->label());
    }
}
