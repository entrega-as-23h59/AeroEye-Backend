<?php

namespace Database\Factories;

use App\Models\Drone;
use App\Models\Factory as FactoryModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Drone>
 */
class DroneFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'factory_id' => FactoryModel::factory(),
            'name' => 'Drone '.fake()->numberBetween(1, 999),
            'serial_number' => fake()->unique()->bothify('SN-########'),
            'battery_level' => fake()->numberBetween(30, 100),
            'is_active' => true,
            'active_since' => now()->subHours(3),
            'last_ping' => now()->subMinute(),
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false, 'active_since' => null, 'last_ping' => now()->subDays(5)]);
    }

    public function lowBattery(): static
    {
        return $this->state(['battery_level' => fake()->numberBetween(1, 10)]);
    }

    public function neverConnected(): static
    {
        return $this->state(['battery_level' => null, 'is_active' => false, 'active_since' => null, 'last_ping' => null]);
    }
}
