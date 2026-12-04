<?php

namespace App\Policies;

use App\Models\Registration;
use App\Models\User;

class RegistrationPolicy
{
    public function view(User $user, Registration $registration): bool
    {
        if ($user->id === $registration->user_id || $user->hasRole('admin')) {
            return true;
        }

        return $user->can('registrations.read')
            && $registration->event?->organizer_id === $user->id;
    }

    public function cancel(User $user, Registration $registration): bool
    {
        if ($user->id === $registration->user_id || $user->hasRole('admin')) {
            return true;
        }

        return $user->can('registrations.manage')
            && $registration->event?->organizer_id === $user->id;
    }
}
