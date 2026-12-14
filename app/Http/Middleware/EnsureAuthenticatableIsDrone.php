<?php

namespace App\Http\Middleware;

use App\Models\Drone;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAuthenticatableIsDrone
{
    /**
     * Only allow active drones whose token carries the telemetry ability.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $drone = $request->user();

        if (! $drone instanceof Drone || ! $drone->is_active || ! $drone->tokenCan('telemetry:write')) {
            abort(403, 'This action is only available to active drones.');
        }

        return $next($request);
    }
}
