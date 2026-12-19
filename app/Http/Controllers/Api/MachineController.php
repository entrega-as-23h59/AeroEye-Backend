<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexMachineRequest;
use App\Http\Requests\StoreMachineRequest;
use App\Http\Requests\UpdateMachineRequest;
use App\Http\Resources\MachineResource;
use App\Models\Factory;
use App\Models\Machine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class MachineController extends Controller
{
    public function index(IndexMachineRequest $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Machine::class);

        return MachineResource::collection(
            Machine::visibleTo($request->user())
                ->filter($request->validated())
                ->with(['belongsToFactory', 'latestHistory'])
                ->latest()
                ->paginate(50)
                ->withQueryString()
        );
    }

    public function store(StoreMachineRequest $request): JsonResponse
    {
        Gate::authorize('create', Machine::class);

        $factory = Factory::visibleTo($request->user())->findOrFail($request->validated('factory_id'));

        if ($factory->machines()->withTrashed()->where('code', $request->validated('code'))->exists()) {
            throw ValidationException::withMessages([
                'code' => 'The code has already been taken.',
            ]);
        }

        $machine = $factory->machines()->create($request->safe()->except('factory_id'));
        $machine->setRelation('belongsToFactory', $factory);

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
