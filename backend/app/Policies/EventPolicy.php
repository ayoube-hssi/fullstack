<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\User;

class EventPolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, Event $event): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->can('events.create');
    }

    public function update(User $user, Event $event): bool
    {
        return $user->can('events.update') && $this->ownsEvent($user, $event);
    }

    public function delete(User $user, Event $event): bool
    {
        return $user->can('events.delete') && $this->ownsEvent($user, $event);
    }

    public function publish(User $user, Event $event): bool
    {
        return $user->can('events.publish') && $this->ownsEvent($user, $event);
    }

    public function manageRegistrations(User $user, Event $event): bool
    {
        return $user->can('registrations.manage') && $this->ownsEvent($user, $event);
    }

    /**
     * An administrator or the organizer who created the event may act on it.
     */
    private function ownsEvent(User $user, Event $event): bool
    {
        return $user->hasRole('admin') || $event->organizer_id === $user->id;
    }
}
