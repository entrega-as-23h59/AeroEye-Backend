<?php

namespace App\Providers;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Carbon::serializeUsing(
            fn (CarbonInterface $date): string => $date->copy()
                ->setTimezone('Europe/Lisbon')
                ->format('d/m/Y H:i:s')
        );
    }
}
