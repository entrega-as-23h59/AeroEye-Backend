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
        [$firstMachine, $secondMachine, $thirdMachine] = Machine::orderBy('id')->take(3)->get()->all();

        [$firstDrone, $secondDrone, $thirdDrone] = Drone::orderBy('id')->take(3)->get()->all();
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
