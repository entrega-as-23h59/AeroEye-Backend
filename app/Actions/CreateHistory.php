<?php

namespace App\Actions;

use App\Events\AnomaliesDetected;
use App\Models\Drone;
use App\Models\History;
use App\Models\Machine;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class CreateHistory
{
    public function __construct(private CreateAnomalies $recordAnomalies) {}

    /**
     * @param  array{machine_id: int, registered_temperature?: float|int|string|null, registered_noise?: float|int|string|null, recorded_at: string, battery_level?: int|null, detections?: array<int, array{type: string, image: UploadedFile}>}  $data
     */
    public function handle(Drone $drone, array $data): History
    {
        return DB::transaction(function () use ($drone, $data): History {
            $machine = $this->findMachineInDroneFactory($drone, (int) $data['machine_id']);

            $history = $machine->history()->create([
                'drone_id' => $drone->id,
                'registered_temperature' => $data['registered_temperature'] ?? null,
                'registered_noise' => $data['registered_noise'] ?? null,
                'recorded_at' => Carbon::parse($data['recorded_at'])->setTimezone(config('app.timezone')),
            ]);

            $history->setRelation('machine', $machine);

            $drone->update(array_filter([
                'last_ping' => now(),
                'battery_level' => $data['battery_level'] ?? null,
                'is_active' => true,
                'active_since' => $drone->is_active ? ($drone->active_since ?? now()) : now(),
            ], fn ($value) => $value !== null));

            $this->recordAnomalies->handle($history, $data['detections'] ?? []);

            if ($history->anomalies()->exists()) {
                AnomaliesDetected::dispatch($history);
            }
            return $history;
        });
    }

    private function findMachineInDroneFactory(Drone $drone, int $machineId): Machine
    {
        return Machine::query()
            ->where('factory_id', $drone->factory_id)
            ->whereKey($machineId)
            ->lockForUpdate()
            ->firstOrFail();
    }
}
