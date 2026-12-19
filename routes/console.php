<?php

use App\Models\Drone;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('model:prune')->daily();
Schedule::command('sanctum:prune-expired --hours=24')->daily();

Schedule::call(function () {
    $limit = now()->subHours(3);

    Drone::where('is_active', true)
        ->where(fn ($q) => $q
            ->where('last_ping', '<', $limit)
            ->orWhere(fn ($q) => $q->whereNull('last_ping')->where('created_at', '<', $limit)))
        ->update(['is_active' => false, 'active_since' => null]);
})->name('deactivate-silent-drones')->everyFiveMinutes();
