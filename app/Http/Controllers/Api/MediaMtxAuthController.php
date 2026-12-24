<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Drone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Laravel\Sanctum\PersonalAccessToken;

class MediaMtxAuthController extends Controller
{
    public function authenticate(Request $request)
    {
        $action = $request->input('action');   // 'publish' or 'read'
        $path = (string)$request->input('path', ''); // e.g. 'drone94'
        $user = $request->input('user');
        $password = $request->input('password');
        $token = $this->extractToken($request);

        // 1. Validate DRONE publishing (publish)
        if ($action === 'publish') {
            if (!$token) {
                return response()->json(['ok' => false, 'message' => 'Missing token'], 401);
            }

            $accessToken = PersonalAccessToken::findToken($token);
            $tokenable = $accessToken?->tokenable;


            // Must be a valid Drone token (prevents Users from publishing)
            if (!$tokenable instanceof Drone || !$tokenable->tokenCan('telemetry:write')) {
                return response()->json(['ok' => false, 'message' => 'Unauthorized publisher'], 401);
            }

            // Anti-hijack: Drone can ONLY publish to its own path (e.g. 'drone94')
            if ($path !== "drone{$tokenable->id}") {
                return response()->json(['ok' => false, 'message' => 'Path mismatch'], 403);
            }

            return response()->json(['ok' => true], 200);
        }

        // 2. Validate USER watching (read)
        if ($action === 'read') {
            $drone = $this->resolveDroneFromPath($path);
            if (!$drone) {
                return response()->json(['ok' => false, 'message' => 'Invalid stream path'], 404);
            }

            $candidateToken = $token ?: $password;

            // Option A: Sanctum Bearer / query token
            if ($candidateToken) {
                $accessToken = PersonalAccessToken::findToken($candidateToken);
                $tokenable = $accessToken?->tokenable;

                if ($tokenable) {
                    if (!Gate::forUser($tokenable)->allows('watch', $drone)) {
                        return response()->json(['ok' => false, 'message' => 'Forbidden'], 403);
                    }
                    return response()->json(['ok' => true], 200);
                }
            }

            // Option B: Basic Auth (email + password)
            if ($user && $password && Auth::once(['email' => $user, 'password' => $password])) {
                if (!Gate::forUser(Auth::user())->allows('watch', $drone)) {
                    return response()->json(['ok' => false, 'message' => 'Forbidden'], 403);
                }
                return response()->json(['ok' => true], 200);
            }

            return response()->json(['ok' => false, 'message' => 'Invalid credentials'], 401);
        }

        // Block all other actions (api, metrics, etc.) by default
        return response()->json(['ok' => false], 403);
    }

    public function stream(Request $request, Drone $drone)
    {
        Gate::authorize('watch', $drone);

        $url = rtrim(config('app.mediamtx_auth_url'), '/');
        $id = $drone->id;

        return response()->json([
            'drone_id' => $id,
            'whep_url' => "{$url}/drone{$id}/whep",
            'viewer_url' => "{$url}/drone{$id}/",
        ]);
    }

    public function drone()
    {
        $drone = Auth::user();
        if (!$drone instanceof Drone) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized'], 401);
        }

        $id = $drone->id;

        return response()->json([
            'drone_id' => $id,
            'listener_url' => config('app.mediamtx_public_url')."/drone{$id}",
        ]);
    }

    private function extractToken(Request $request): ?string
    {
        $token = $request->input('token');
        if ($token) {
            return $token;
        }

        if ($request->filled('query')) {
            parse_str($request->input('query'), $queryParams);
            return $queryParams['token'] ?? null;
        }

        return null;
    }

    private function resolveDroneFromPath(string $path): ?Drone
    {
        if (!preg_match('/^drone(\d+)$/', $path, $matches)) {
            return null;
        }

        return Drone::find((int)$matches[1]);
    }
}
