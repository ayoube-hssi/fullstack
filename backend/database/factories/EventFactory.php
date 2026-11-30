<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startsAt = fake()->dateTimeBetween('+15 days', '+90 days');
        $title = Str::title(fake()->unique()->words(3, true));

        return [
            'slug' => Str::slug($title).'-'.fake()->unique()->numerify('####'),
            'title' => $title,
            'description' => fake()->paragraphs(3, true),
            'starts_at' => $startsAt,
            'ends_at' => (clone $startsAt)->modify('+'.fake()->numberBetween(2, 8).' hours'),
            'registration_deadline' => (clone $startsAt)->modify('-'.fake()->numberBetween(2, 10).' days'),
            'location' => fake()->city().', '.fake()->streetAddress(),
            'capacity' => fake()->numberBetween(10, 100),
            'reserved_count' => 0,
            'status' => 'draft',
            'cover_path' => null,
            'organizer_id' => User::factory(),
            'category_id' => Category::factory(),
        ];
    }

    /**
     * Indicate that the event is published.
     */
    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'published',
        ]);
    }

    /**
     * Indicate that the event is cancelled.
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'cancelled',
        ]);
    }

    /**
     * Indicate that the event is completed.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'completed',
        ]);
    }

    /**
     * Indicate that the event already took place.
     */
    public function past(): static
    {
        return $this->state(function (array $attributes) {
            $startsAt = fake()->dateTimeBetween('-90 days', '-2 days');

            return [
                'starts_at' => $startsAt,
                'ends_at' => (clone $startsAt)->modify('+4 hours'),
                'registration_deadline' => (clone $startsAt)->modify('-5 days'),
                'status' => 'completed',
            ];
        });
    }

    /**
     * Indicate that every place is taken.
     */
    public function full(): static
    {
        return $this->state(fn (array $attributes) => [
            'reserved_count' => $attributes['capacity'],
        ]);
    }
}
