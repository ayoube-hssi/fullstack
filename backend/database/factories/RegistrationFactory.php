<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Registration>
 */
class RegistrationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'user_id' => User::factory(),
            'status' => 'confirmed',
            'registered_at' => now(),
            'cancelled_at' => null,
            'cancellation_reason' => null,
            'checked_in_at' => null,
        ];
    }

    /**
     * Indicate that the registration was cancelled.
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancellation_reason' => 'Annulation à la demande du participant.',
        ]);
    }

    /**
     * Indicate that the participant is on the waiting list.
     */
    public function waitlisted(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'waitlisted',
            'registered_at' => now(),
        ]);
    }
}
