<?php

namespace App\Actions;

use App\Models\Drone;
use Illuminate\Support\Facades\DB;

class CreateDrone
{
    /**
     * @param  array<string, mixed>  $attributes
     * @return array{drone: Drone, token: string}
     */
    public function handle(array $attributes): array
    {
        return DB::transaction(function () use ($attributes): array {
            $drone = Drone::create($attributes);

            $token = $drone->createToken('drone', ['telemetry:write'])->plainTextToken;

            return [
                'drone' => $drone,
                'token' => $token,
            ];
        });
    }
}
