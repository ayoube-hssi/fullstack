<?php

namespace App\Policies;

use App\Models\Registration;
use App\Models\User;

class RegistrationPolicy
{
    public function view(User $user, Registration $registration): bool
    {
        return false;
    }

    public function cancel(User $user, Registration $registration): bool
    {
        return false;
    }
}
