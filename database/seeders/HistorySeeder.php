<?php

namespace Database\Seeders;

use App\Models\Drone;
use App\Models\History;
use App\Models\Machine;
use Illuminate\Database\Seeder;

class HistorySeeder extends Seeder
{
    /**
     * Seed the application's machine readings.
     */
    public function run(): void
    {
        $firstMachine = Machine::where('code', 'PRS-01')->firstOrFail();
        $secondMachine = Machine::where('code', 'TRN-02')->firstOrFail();
        $thirdMachine = Machine::where('code', 'CMP-03')->firstOrFail();

        $firstDrone = Drone::where('serial_number', 'DRN-SP-0001')->firstOrFail();
        $secondDrone = Drone::where('serial_number', 'DRN-CWB-0002')->firstOrFail();
        $thirdDrone = Drone::where('serial_number', 'DRN-REC-0003')->firstOrFail();

        $history = [
            [
                'machine_id' => $firstMachine->id,
                'drone_id' => $firstDrone->id,
                'registered_temperature' => 72.50,
                'registered_noise' => 88.10,
            ],
            [
                'machine_id' => $secondMachine->id,
                'drone_id' => $secondDrone->id,
                'registered_temperature' => 63.40,
                'registered_noise' => 91.50,
            ],
            [
                'machine_id' => $thirdMachine->id,
                'drone_id' => $thirdDrone->id,
                'registered_temperature' => 86.30,
                'registered_noise' => 96.00,
            ],
        ];

        foreach ($history as $data) {
            History::updateOrCreate(
                [
                    'machine_id' => $data['machine_id'],
                    'drone_id' => $data['drone_id'],
                ],
                $data,
            );
        }
    }
}
