<?php

namespace Database\Factories;

use App\Models\Factory as FactoryModel;
use App\Models\Machine;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Machine>
 */
class MachineFactory extends Factory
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
            'name' => fake()->randomElement(['Prensa', 'Torno', 'Compressor', 'Fresadora', 'Caldeira', 'Gerador', 'Bomba']).' '.fake()->numberBetween(1, 99),
            'code' => fake()->unique()->bothify('MAC-####??'),
            'location' => fake()->bothify('Hall ##'),
            'max_temperature' => fake()->numberBetween(50, 90),
            'max_noise' => fake()->numberBetween(75, 100),
        ];
    }
}
