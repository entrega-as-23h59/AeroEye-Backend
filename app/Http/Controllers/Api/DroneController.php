<?php

namespace App\Http\Controllers\Api;

use App\Actions\CreateDrone;
use App\Http\Controllers\Controller;
use App\Http\Requests\IndexDroneRequest;
use App\Http\Requests\StoreDroneRequest;
use App\Http\Requests\UpdateDroneRequest;
use App\Http\Resources\DroneResource;
use App\Models\Drone;
use App\Models\Factory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class DroneController extends Controller
{
    public function index(IndexDroneRequest $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Drone::class);

        return DroneResource::collection(
            Drone::visibleTo($request->user())
                ->with('belongsToFactory')
                ->withCount('anomalies')
                ->filter($request->validated())
                ->latest()
                ->paginate(50)
                ->withQueryString()
        );
    }

    public function ping(Request $request): JsonResponse
    {
        $drone = request()->drone();

        $data = $request->validate([
            'battery_level' => ['nullable', 'integer', 'between:0,100'],
        ]);

        $drone->update([
            'last_ping' => now(),
            'battery_level' => $data['battery_level'] ?? $drone->battery_level,
            'is_active' => true,
            'active_since' => $drone->is_active ? ($drone->active_since ?? now()) : now(),
        ]);

        return response()->json(['message' => 'Pong']);
    }

    public function store(StoreDroneRequest $request, CreateDrone $createDrone): JsonResponse
    {
        Gate::authorize('create', Drone::class);

        Factory::visibleTo($request->user())->findOrFail($request->validated('factory_id'));

        ['drone' => $drone, 'tokens' => $tokens] = $createDrone->handle($request->validated());

        return (new DroneResource($drone))
            ->additional($tokens)
            ->response()
            ->setStatusCode(201);
    }

    public function issueToken(Drone $drone): JsonResponse
    {
        Gate::authorize('issueToken', $drone);

        $drone->tokens()->delete();

        return response()->json($drone->issueTokens(), 201);
    }

    public function revokeToken(Drone $drone): JsonResponse
    {
        Gate::authorize('issueToken', $drone);

        $drone->tokens()->delete();

        return response()->json(['message' => 'Tokens revoked.']);
    }

    public function refreshToken(Request $request): JsonResponse
    {
        Gate::authorize('refreshToken', Drone::class);

        $drone = $request->user();
        $oldToken = $drone->currentAccessToken();
        $oldTokenExpiresAt = now()->addMinutes(5);

        if ($oldToken->expires_at->gt($oldTokenExpiresAt)) {
            $oldToken->update(['expires_at' => $oldTokenExpiresAt]);
        }

        return response()->json($drone->issueTokens());
    }

    public function show(Drone $drone): DroneResource
    {
        Gate::authorize('view', $drone);

        return new DroneResource($drone);
    }

    public function update(UpdateDroneRequest $request, Drone $drone): DroneResource
    {
        Gate::authorize('update', $drone);

        $drone->update($request->validated());

        return new DroneResource($drone);
    }

    public function destroy(Drone $drone): Response
    {
        Gate::authorize('delete', $drone);

        $drone->delete();

        return response()->noContent();
    }

    public function restore(Drone $drone): DroneResource
    {
        Gate::authorize('restore', $drone);

        $drone->restore();

        return new DroneResource($drone);
    }

    public function forceDelete(Drone $drone): Response
    {
        Gate::authorize('forceDelete', $drone);

        $drone->forceDelete();

        return response()->noContent();
    }
}
