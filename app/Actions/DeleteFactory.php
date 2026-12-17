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

class DeleteFactory
{
    public function handle(Factory $factory): void
    {
        DB::transaction(function () use ($factory): void {
            $machineIds = $factory->machines()->pluck('id');
            $droneIds = $factory->drones()->pluck('id');
            $historyIds = History::query()
                ->where(fn ($query) => $query->whereIn('machine_id', $machineIds)->orWhereIn('drone_id', $droneIds))
                ->pluck('id');
            $userIdsOnlyInThisFactory = User::query()
                ->whereIn('role', [UserRole::Manager->value, UserRole::Operator->value])
                ->whereHas('factories', fn ($query) => $query->whereKey($factory->id))
                ->whereDoesntHave('factories', fn ($query) => $query->whereKeyNot($factory->id))
                ->pluck('id');

            $deletedAt = ['deleted_at' => now()];

            Anomaly::query()->whereIn('history_id', $historyIds)->update($deletedAt);
            History::query()->whereIn('id', $historyIds)->update($deletedAt);
            Machine::query()->whereIn('id', $machineIds)->update($deletedAt);
            Drone::query()->whereIn('id', $droneIds)->update($deletedAt);
            User::query()->whereIn('id', $userIdsOnlyInThisFactory)->update($deletedAt);
            Factory::query()->whereKey($factory->id)->update($deletedAt);

            $factory->refresh();
        });
    }
}
