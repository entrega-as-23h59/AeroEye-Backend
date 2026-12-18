<?php

namespace Database\Factories;

use App\Models\Drone;
use App\Models\History;
use App\Models\Machine;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<History>
 */
class HistoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'machine_id' => Machine::factory(),
            'drone_id' => fn (array $attributes) => Drone::factory()->state([
                'factory_id' => Machine::findOrFail($attributes['machine_id'])->factory_id,
            ]),
            'registered_temperature' => fn (array $attributes) => $this->machineLimit($attributes, 'max_temperature') - fake()->randomFloat(2, 1, 25),
            'registered_noise' => fn (array $attributes) => $this->machineLimit($attributes, 'max_noise') - fake()->randomFloat(2, 1, 25),
            'recorded_at' => now(),
        ];
    }

    public function hot(): static
    {
        return $this->state(['registered_temperature' => fn (array $attributes) => $this->machineLimit($attributes, 'max_temperature') + fake()->randomFloat(2, 1, 30)]);
    }

    public function noisy(): static
    {
        return $this->state(['registered_noise' => fn (array $attributes) => $this->machineLimit($attributes, 'max_noise') + fake()->randomFloat(2, 1, 30)]);
    }

    public function atLimit(): static
    {
        return $this->state([
            'registered_temperature' => fn (array $attributes) => $this->machineLimit($attributes, 'max_temperature'),
            'registered_noise' => fn (array $attributes) => $this->machineLimit($attributes, 'max_noise'),
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function machineLimit(array $attributes, string $column): float
    {
        return Machine::findOrFail($attributes['machine_id'])->{$column};
    }
}
