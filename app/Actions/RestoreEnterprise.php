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

class RestoreEnterprise
{
    /**
     * Restore the enterprise together with everything DeleteEnterprise removed with it.
     *
     * Only records whose deleted_at matches the enterprise's are restored, so anything
     * deleted on its own before the enterprise stays deleted.
     */
    public function handle(Enterprise $enterprise): void
    {
        DB::transaction(function () use ($enterprise): void {
            $deletedAt = $enterprise->deleted_at;

            $factoryIds = Factory::onlyTrashed()
                ->where('enterprise_id', $enterprise->id)
                ->where('deleted_at', $deletedAt)
                ->pluck('id');
            $machineIds = Machine::onlyTrashed()
                ->whereIn('factory_id', $factoryIds)
                ->where('deleted_at', $deletedAt)
                ->pluck('id');
            $droneIds = Drone::onlyTrashed()
                ->whereIn('factory_id', $factoryIds)
                ->where('deleted_at', $deletedAt)
                ->pluck('id');
            $historyIds = History::onlyTrashed()
                ->where(fn ($query) => $query->whereIn('machine_id', $machineIds)->orWhereIn('drone_id', $droneIds))
                ->where('deleted_at', $deletedAt)
                ->pluck('id');

            $enterprise->restore();

            User::onlyTrashed()
                ->whereKey($enterprise->user_id)
                ->where('deleted_at', $deletedAt)
                ->restore();

            Factory::onlyTrashed()->whereIn('id', $factoryIds)->restore();

            User::onlyTrashed()
                ->whereIn('role', [UserRole::Manager->value, UserRole::Operator->value])
                ->whereHas('factories', fn ($query) => $query->withTrashed()->whereIn('factories.id', $factoryIds))
                ->where('deleted_at', $deletedAt)
                ->restore();

            Machine::onlyTrashed()->whereIn('id', $machineIds)->restore();
            Drone::onlyTrashed()->whereIn('id', $droneIds)->restore();
            History::onlyTrashed()->whereIn('id', $historyIds)->restore();

            Anomaly::onlyTrashed()
                ->whereIn('history_id', $historyIds)
                ->where('deleted_at', $deletedAt)
                ->restore();
        });
    }
}
