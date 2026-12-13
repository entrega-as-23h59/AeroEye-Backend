<?php

namespace App\Actions;

use App\Enums\UserRole;
use App\Models\Anomaly;
use App\Models\Drone;
use App\Models\Enterprise;
use App\Models\Factory;
use App\Models\History;
use App\Models\Machine;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DeleteEnterprise
{
    /**
     * Soft delete the enterprise together with its factories, machines, drones,
     * history, anomalies, members (managers and operators) and owner.
     *
     * Technicians are kept: they are not tied to an enterprise.
     */
    public function handle(Enterprise $enterprise): void
    {
        DB::transaction(function () use ($enterprise): void {
            $factoryIds = $enterprise->factories()->pluck('id');
            $machineIds = Machine::query()->whereIn('factory_id', $factoryIds)->pluck('id');
            $droneIds = Drone::query()->whereIn('factory_id', $factoryIds)->pluck('id');
            $historyIds = History::query()
                ->whereIn('machine_id', $machineIds)
                ->orWhereIn('drone_id', $droneIds)
                ->pluck('id');

            Anomaly::query()->whereIn('history_id', $historyIds)->delete();
            History::query()->whereIn('id', $historyIds)->delete();
            Machine::query()->whereIn('id', $machineIds)->delete();
            Drone::query()->whereIn('id', $droneIds)->delete();

            User::query()
                ->whereIn('role', [UserRole::Manager->value, UserRole::Operator->value])
                ->whereHas('factories', fn ($query) => $query->whereIn('factories.id', $factoryIds))
                ->delete();

            Factory::query()->whereIn('id', $factoryIds)->delete();

            $enterprise->owner()->delete();
            $enterprise->delete();
        });
    }
}
