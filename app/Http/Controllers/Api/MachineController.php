<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\IndexMachineRequest;
use App\Http\Requests\StoreMachineRequest;
use App\Http\Requests\UpdateMachineRequest;
use App\Http\Resources\MachineResource;
use App\Models\Factory;
use App\Models\History;
use App\Models\Machine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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

    public function charts(Request $request, Machine $machine): JsonResponse
    {

        Gate::authorize('view', $machine);

        $days = collect(range(6, 0))->map(fn (int $daysAgo) => today()->subDays($daysAgo));

        $averages = $machine->history()
            ->where('recorded_at', '>=', $days->first())
            ->where('recorded_at', '<', today()->addDay())
            ->selectRaw(
                'DATE(recorded_at) as day, AVG(NULLIF(registered_temperature, ?)) as temperature, AVG(NULLIF(registered_noise, ?)) as noise',
                [History::NO_READING, History::NO_READING]
            )
            ->groupByRaw('DATE(recorded_at)')
            ->toBase()
            ->get()
            ->keyBy('day');

        $dailyAverages = fn (string $reading) => $days->map(function ($day) use ($averages, $reading): ?float {
            $average = $averages->get($day->toDateString())?->{$reading};

            return $average === null ? null : round((float) $average, 1);
        });

        return response()->json([
            'labels' => $days->map->format('d/m'),
            'temperatures' => $dailyAverages('temperature'),
            'noises' => $dailyAverages('noise'),
        ]);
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
