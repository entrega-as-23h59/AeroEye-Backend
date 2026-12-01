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
use App\Enums\UserRole;

class AnomalySeeder extends Seeder
{
    /**
     * Seed the application's anomalies.
     */
    public function run(): void
    {
        [$firstMachine, $secondMachine] = Machine::orderBy('id')->take(2)->get()->all();

        [$firstDrone, $secondDrone] = Drone::orderBy('id')->take(2)->get()->all();

        $technician = User::where('role', UserRole::Technician)->firstOrFail();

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
                'annotations' => null,
                'solved_at' => null,
            ],
            [
                'history_id' => $secondHistory->id,
                'technician_id' => $technician->id,
                'type' => AnomalyType::Temperature,
                'status' => AnomalyStatus::InProgress,
                'media_path' => null,
                'annotations' => null,
                'solved_at' => null,
            ],
            [
                'history_id' => $secondHistory->id,
                'technician_id' => null,
                'type' => AnomalyType::Noise,
                'status' => AnomalyStatus::Detected,
                'media_path' => null,
                'annotations' => null,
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
