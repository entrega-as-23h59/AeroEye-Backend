<?php

namespace Database\Seeders;

use App\Models\Factory;
use App\Models\Machine;
use Illuminate\Database\Seeder;

class MachineSeeder extends Seeder
{
    /**
     * Seed the application's machines.
     */
    public function run(): void
    {
        $firstFactory = Factory::where('code', 'SP-01')->firstOrFail();
        $secondFactory = Factory::where('code', 'CWB-01')->firstOrFail();
        $thirdFactory = Factory::where('code', 'REC-01')->firstOrFail();

        $machines = [
            [
                'factory_id' => $firstFactory->id,
                'name' => 'Máquina 1',
                'code' => 'PRS-01',
                'location' => 'Piso 1',
                'max_temperature' => 75.00,
                'max_noise' => 90.00,
            ],
            [
                'factory_id' => $secondFactory->id,
                'name' => 'Máquina 2',
                'code' => 'TRS-02',
                'location' => 'Piso 2',
                'max_temperature' => 65.00,
                'max_noise' => 85.00,
            ],
            [
                'factory_id' => $thirdFactory->id,
                'name' => 'Máquina 3',
                'code' => 'CMP-03',
                'location' => 'Piso 3',
                'max_temperature' => 80.00,
                'max_noise' => 95.00,
            ],
        ];

        foreach ($machines as $data) {
            Machine::updateOrCreate(
                [
                    'factory_id' => $data['factory_id'],
                    'code' => $data['code'],
                ],
                $data,
            );
        }
    }
}
