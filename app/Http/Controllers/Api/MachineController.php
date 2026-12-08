<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMachineRequest;
use App\Http\Requests\UpdateMachineRequest;
use App\Http\Resources\MachineResource;
use App\Models\Machine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class MachineController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Machine::class);

        return MachineResource::collection(
            Machine::visibleTo($request->user())->latest()->paginate(15)
        );
    }

    public function store(StoreMachineRequest $request): JsonResponse
    {
        Gate::authorize('create', Machine::class);

        $machine = Machine::create($request->validated());

        return (new MachineResource($machine))->response()->setStatusCode(201);
    }

    public function show(Machine $machine): MachineResource
    {
        Gate::authorize('view', $machine);

        return new MachineResource($machine);
    }

    public function update(UpdateMachineRequest $request, Machine $machine): MachineResource
    {
        Gate::authorize('update', $machine);

        $machine->update($request->validated());

        return new MachineResource($machine);
    }

    public function destroy(Machine $machine): Response
    {
        Gate::authorize('delete', $machine);

        $machine->delete();

        return response()->noContent();
    }

    public function restore(Machine $machine): MachineResource
    {
        Gate::authorize('restore', $machine);

        $machine->restore();

        return new MachineResource($machine);
    }

    public function forceDelete(Machine $machine): Response
    {
        Gate::authorize('forceDelete', $machine);

        $machine->forceDelete();

        return response()->noContent();
    }
}
