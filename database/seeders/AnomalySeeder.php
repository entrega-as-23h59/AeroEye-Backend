<?php

namespace Database\Seeders;

use App\Enums\AnomalyStatus;
use App\Enums\AnomalyType;
use App\Models\Anomaly;
use App\Models\Drone;
use App\Models\History;
use App\Models\Machine;
use App\Models\User;
use Illuminate\Database\Seeder;

class AnomalySeeder extends Seeder
{
    /**
     * Seed the application's anomalies.
     */
    public function run(): void
    {
        $firstMachine = Machine::where('code', 'TRN-02')->firstOrFail();
        $secondMachine = Machine::where('code', 'CMP-03')->firstOrFail();

        $firstDrone = Drone::where('serial_number', 'DRN-CWB-0002')->firstOrFail();
        $secondDrone = Drone::where('serial_number', 'DRN-REC-0003')->firstOrFail();

        $technician = User::where('email', 'carla.souza@aeroye.test')->firstOrFail();

        $firstHistory = History::where('machine_id', $firstMachine->id)
            ->where('drone_id', $firstDrone->id)
            ->firstOrFail();

        $secondHistory = History::where('machine_id', $secondMachine->id)
            ->where('drone_id', $secondDrone->id)
            ->firstOrFail();

        $anomalies = [
            [
                'history_id' => $firstHistory->id,
                'technician_id' => null,
                'type' => AnomalyType::Noise,
                'status' => AnomalyStatus::Detected,
                'media_path' => null,
                'annotations' => [],
                'solved_at' => null,
            ],
            [
                'history_id' => $secondHistory->id,
                'technician_id' => $technician->id,
                'type' => AnomalyType::Temperature,
                'status' => AnomalyStatus::InProgress,
                'media_path' => null,
                'annotations' => [],
                'solved_at' => null,
            ],
            [
                'history_id' => $secondHistory->id,
                'technician_id' => null,
                'type' => AnomalyType::Noise,
                'status' => AnomalyStatus::Detected,
                'media_path' => null,
                'annotations' => [],
                'solved_at' => null,
            ],
        ];

        foreach ($anomalies as $data) {
            Anomaly::updateOrCreate(
                [
                    'history_id' => $data['history_id'],
                    'type' => $data['type'],
                ],
                $data,
            );
        }
    }
}
