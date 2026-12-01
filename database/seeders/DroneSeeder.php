<?php

namespace Database\Seeders;

use App\Models\Drone;
use App\Models\Factory;
use Illuminate\Database\Seeder;

class DroneSeeder extends Seeder
{
    /**
     * Seed the application's drones.
     */
    public function run(): void
    {
        $firstFactory = Factory::where('code', 'SP-01')->firstOrFail();
        $secondFactory = Factory::where('code', 'CWB-01')->firstOrFail();
        $thirdFactory = Factory::where('code', 'REC-01')->firstOrFail();

        $drones = [
            [
                'factory_id' => $firstFactory->id,
                'name' => 'Nome 1',
                'serial_number' => 'DRN-SP-0001',
                'battery_level' => 87,
                'is_active' => true,
                'active_since' => now()->subHour(),
                'last_ping' => now()->subMinutes(2),
            ],
            [
                'factory_id' => $secondFactory->id,
                'name' => 'Nome 2',
                'serial_number' => 'DRN-CWB-0002',
                'battery_level' => 64,
                'is_active' => true,
                'active_since' => now()->subHours(3),
                'last_ping' => now()->subMinutes(5),
            ],
            [
                'factory_id' => $thirdFactory->id,
                'name' => 'Nome 3',
                'serial_number' => 'DRN-REC-0003',
                'battery_level' => 32,
                'is_active' => false,
                'active_since' => null,
                'last_ping' => now()->subHours(2),
            ],
        ];

        foreach ($drones as $data) {
            Drone::updateOrCreate(
                ['serial_number' => $data['serial_number']],
                $data,
            );
        }
    }
}
