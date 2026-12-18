<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Enterprise;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Enterprise>
 */
class EnterpriseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->state(['role' => UserRole::Admin]),
            'name' => fake()->company(),
            'code' => fake()->unique()->bothify('ENT-####??'),
            'logo_path' => null,
            'description' => fake()->optional(0.8)->sentence(),
        ];
    }
}
