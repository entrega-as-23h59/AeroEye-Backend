<?php

namespace App\Actions;

use App\Enums\UserRole;
use App\Models\Anomaly;
use App\Models\Drone;
use App\Models\Factory;
use App\Models\History;
use App\Models\Machine;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RestoreFactory
{
    public function handle(Factory $factory): void
    {
        DB::transaction(function () use ($factory): void {
            $deletedAt = $factory->deleted_at;

            $machineIds = Machine::onlyTrashed()
                ->where('factory_id', $factory->id)
                ->where('deleted_at', $deletedAt)
                ->pluck('id');
            $droneIds = Drone::onlyTrashed()
                ->where('factory_id', $factory->id)
                ->where('deleted_at', $deletedAt)
                ->pluck('id');
            $historyIds = History::onlyTrashed()
                ->where(fn ($query) => $query->whereIn('machine_id', $machineIds)->orWhereIn('drone_id', $droneIds))
                ->where('deleted_at', $deletedAt)
                ->pluck('id');

            $factory->restore();

            User::onlyTrashed()
                ->whereIn('role', [UserRole::Manager->value, UserRole::Operator->value])
                ->whereHas('factories', fn ($query) => $query->whereKey($factory->id))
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
