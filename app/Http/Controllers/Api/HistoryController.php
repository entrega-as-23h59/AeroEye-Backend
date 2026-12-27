<?php

namespace App\Http\Controllers\Api;

use App\Actions\CreateHistory;
use App\Enums\AnomalyType;
use App\Http\Controllers\Controller;
use App\Http\Requests\IndexHistoryRequest;
use App\Http\Requests\StoreHistoryRequest;
use App\Http\Requests\UpdateHistoryRequest;
use App\Http\Resources\HistoryResource;
use App\Models\History;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class HistoryController extends Controller
{
    public function index(IndexHistoryRequest $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', History::class);

        return HistoryResource::collection(
            History::visibleTo($request->user())
                ->filter($request->validated())
                ->latest()
                ->paginate(50)
                ->withQueryString()
        );
    }

    public function store(StoreHistoryRequest $request, CreateHistory $recordDroneReading): JsonResponse
    {
        $data = $request->validated();
        $data['detections'] = array_map(
            static fn (array $detection): array => $detection['type'] === 'oil_leak'
                ? [...$detection, 'type' => AnomalyType::Oil->value]
                : $detection,
            $data['detections'] ?? [],
        );

        $history = $recordDroneReading->handle($request->drone(), $data);

        return (new HistoryResource($history->load('anomalies')))->response()->setStatusCode(201);
    }

    public function show(History $history): HistoryResource
    {
        Gate::authorize('view', $history);

        return new HistoryResource($history);
    }

    public function update(UpdateHistoryRequest $request, History $history): HistoryResource
    {
        Gate::authorize('update', $history);

        $history->update($request->validated());

        return new HistoryResource($history);
    }

    public function destroy(History $history): Response
    {
        Gate::authorize('delete', $history);

        $history->delete();

        return response()->noContent();
    }

    public function restore(History $history): HistoryResource
    {
        Gate::authorize('restore', $history);

        $history->restore();

        return new HistoryResource($history);
    }

    public function forceDelete(History $history): Response
    {
        Gate::authorize('forceDelete', $history);

        $history->forceDelete();

        return response()->noContent();
    }
}
