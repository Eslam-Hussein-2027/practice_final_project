<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProviderProfileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->provider(),
            'category_id' => Category::factory(),
            'city' => fake()->city(),
            'headline' => fake()->sentence(3),
            'bio' => fake()->paragraph(),
            'status' => 'pending',
            'rating_avg' => fake()->randomFloat(2, 3, 5),
            'rating_count' => fake()->numberBetween(1, 40),
        ];
    }

    public function approved(): static
    {
        return $this->state(fn () => ['status' => 'approved']);
    }
}
