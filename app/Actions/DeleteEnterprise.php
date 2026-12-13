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
     *
     * Every record gets the same deleted_at so RestoreEnterprise can find exactly
     * what was removed together with the enterprise.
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

            $deletedAt = ['deleted_at' => now()];

            Anomaly::query()->whereIn('history_id', $historyIds)->update($deletedAt);
            History::query()->whereIn('id', $historyIds)->update($deletedAt);
            Machine::query()->whereIn('id', $machineIds)->update($deletedAt);
            Drone::query()->whereIn('id', $droneIds)->update($deletedAt);

            User::query()
                ->whereIn('role', [UserRole::Manager->value, UserRole::Operator->value])
                ->whereHas('factories', fn ($query) => $query->whereIn('factories.id', $factoryIds))
                ->update($deletedAt);

            Factory::query()->whereIn('id', $factoryIds)->update($deletedAt);

            User::query()->whereKey($enterprise->user_id)->update($deletedAt);
            Enterprise::query()->whereKey($enterprise->id)->update($deletedAt);

            $enterprise->refresh();
        });
    }
}
