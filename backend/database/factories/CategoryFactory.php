<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $nom = Str::title(fake()->unique()->words(2, true));

        return [
            'nom' => $nom,
            'slug' => Str::slug($nom).'-'.fake()->unique()->numerify('####'),
            'description' => fake()->sentence(14),
        ];
    }
}
