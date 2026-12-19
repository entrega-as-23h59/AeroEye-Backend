<?php

namespace App\Actions;

use App\Models\Drone;
use Illuminate\Support\Facades\DB;

class CreateDrone
{
    /**
     * @param  array<string, mixed>  $attributes
     * @return array{drone: Drone, tokens: array{token: string, expires_in: int, refresh_token: string}}
     */
    public function handle(array $attributes): array
    {
        return DB::transaction(function () use ($attributes): array {
            $drone = Drone::create($attributes)->refresh();

            return [
                'drone' => $drone,
                'tokens' => $drone->issueTokens(),
            ];
        });
    }
}
