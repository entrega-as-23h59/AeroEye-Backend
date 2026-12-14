<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAuthenticatableIsUser
{
    /**
     * Reject requests authenticated with a token that does not belong to a user (e.g. a drone token).
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() instanceof User) {
            abort(403, 'This action is only available to users.');
        }

        return $next($request);
    }
}
