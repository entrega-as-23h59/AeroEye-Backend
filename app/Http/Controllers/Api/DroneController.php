<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDroneRequest;
use App\Http\Requests\UpdateDroneRequest;
use App\Http\Resources\DroneResource;
use App\Models\Drone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class DroneController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Drone::class);

        return DroneResource::collection(
            Drone::visibleTo($request->user())->latest()->paginate(15)
        );
    }

    public function store(StoreDroneRequest $request): JsonResponse
    {
        Gate::authorize('create', Drone::class);

        $drone = Drone::create($request->validated());

        return (new DroneResource($drone))->response()->setStatusCode(201);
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

    public function activate(Drone $drone): DroneResource
    {
        Gate::authorize('update', $drone);

        if ($drone->is_active) {
            abort(422, 'Drone is already active.');
        }

        $drone->update([
            'is_active' => true,
            'active_since' => now(),
        ]);

        return new DroneResource($drone);
    }

    public function deactivate(Drone $drone): DroneResource
    {
        Gate::authorize('update', $drone);

        if (! $drone->is_active) {
            abort(422, 'Drone is already inactive.');
        }

        $drone->update([
            'is_active' => false,
            'active_since' => null,
        ]);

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
