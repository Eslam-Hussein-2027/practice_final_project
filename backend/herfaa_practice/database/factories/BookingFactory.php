<?php

namespace Database\Factories;

use App\Models\ProviderProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class BookingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'customer_id' => User::factory(),
            'provider_profile_id' => ProviderProfile::factory()->approved(),
            'service_description' => fake()->sentence(),
            'preferred_date' => fake()->dateTimeBetween('now', '+1 month')->format('Y-m-d'),
            'status' => 'pending',
        ];
    }

    public function accepted(): static
    {
        return $this->state(fn () => ['status' => 'accepted']);
    }
}
