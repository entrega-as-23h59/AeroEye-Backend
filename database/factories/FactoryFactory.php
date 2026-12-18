<?php

namespace Database\Factories;

use App\Models\Enterprise;
use App\Models\Factory as FactoryModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FactoryModel>
 */
class FactoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'enterprise_id' => Enterprise::factory(),
            'name' => fake()->city().' Plant',
            'code' => fake()->unique()->bothify('FAC-####??'),
            'location' => fake()->city(),
        ];
    }
}
