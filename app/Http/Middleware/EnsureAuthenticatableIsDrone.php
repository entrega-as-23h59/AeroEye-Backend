<?php

namespace App\Http\Middleware;

use App\Models\Drone;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAuthenticatableIsDrone
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $drone = $request->user();

        if (! $drone instanceof Drone || ! $drone->tokenCan('telemetry:write')) {
            abort(403, 'This action is only available to drones.');
        }

        if (! $drone->is_active && ! $request->routeIs('drones.ping')) {
            abort(403, 'This action is only available to active drones.');
        }

        return $next($request);
    }
}
