<?php

namespace App\Enums;

enum RegistrationStatus: string
{
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';
    case Waitlisted = 'waitlisted';

    /**
     * @return array<int, self>
     */
    public function transitionAllowedTo(): array
    {
        return match ($this) {
            self::Confirmed => [self::Cancelled],
            self::Cancelled => [self::Confirmed],
            self::Waitlisted => [self::Confirmed, self::Cancelled],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->transitionAllowedTo(), true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Confirmed => 'Confirmée',
            self::Cancelled => 'Annulée',
            self::Waitlisted => "En liste d'attente",
        };
    }
}
