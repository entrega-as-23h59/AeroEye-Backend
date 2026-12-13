<?php

namespace App\Http\Controllers\Api;

use App\Enums\AnomalyStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\AssignAnomalyRequest;
use App\Http\Requests\StoreAnomalyRequest;
use App\Http\Requests\UpdateAnomalyRequest;
use App\Http\Resources\AnomalyResource;
use App\Models\Anomaly;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class AnomalyController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Anomaly::class);

        return AnomalyResource::collection(
            Anomaly::visibleTo($request->user())->latest()->paginate(15)
        );
    }

    public function store(StoreAnomalyRequest $request): JsonResponse
    {
        Gate::authorize('create', Anomaly::class);

        $anomaly = Anomaly::create($request->validated());

        return (new AnomalyResource($anomaly))->response()->setStatusCode(201);
    }

    public function show(Anomaly $anomaly): AnomalyResource
    {
        Gate::authorize('view', $anomaly);

        return new AnomalyResource($anomaly);
    }

    public function update(UpdateAnomalyRequest $request, Anomaly $anomaly): AnomalyResource
    {
        Gate::authorize('update', $anomaly);

        $anomaly->update($request->validated());

        return new AnomalyResource($anomaly);
    }

    public function assign(AssignAnomalyRequest $request, Anomaly $anomaly): AnomalyResource
    {
        Gate::authorize('assign', $anomaly);

        $technicianId = $request->validated('technician_id');

        abort_if($anomaly->status === AnomalyStatus::Detected,409, 'Anomaly is not verified');
        abort_if($anomaly->status === AnomalyStatus::InProgress,409, 'Anomaly is already in progress');
        abort_if($anomaly->status === AnomalyStatus::Resolved, 409, 'Anomaly is already resolved');

        Anomaly::query()
            ->where('history_id', $anomaly->history_id)
            ->where('status', '!=', AnomalyStatus::Resolved->value)
            ->update([
                'technician_id' => $technicianId,
                'status' => $technicianId
                    ? AnomalyStatus::Assigned->value
                    : AnomalyStatus::Detected->value,
            ]);

        return new AnomalyResource($anomaly->refresh());
    }

    public function unassign(Anomaly $anomaly): AnomalyResource
    {
        Gate::authorize('unassign', $anomaly);

        abort_if($anomaly->status === AnomalyStatus::Detected, 409, 'Anomaly is not verified');
        abort_if($anomaly->status === AnomalyStatus::Verified, 409, 'Anomaly is not assigned');
        abort_if($anomaly->status === AnomalyStatus::Resolved, 409, 'Anomaly is already resolved');

        Anomaly::query()
            ->where('history_id', $anomaly->history_id)
            ->whereIn('status', [AnomalyStatus::Assigned->value, AnomalyStatus::InProgress->value])
            ->update([
                'technician_id' => null,
                'status' => AnomalyStatus::Verified->value,
            ]);

        return new AnomalyResource($anomaly->refresh());
    }

    public function verify (Anomaly $anomaly): AnomalyResource {
        Gate::authorize('verify', $anomaly);

        abort_if($anomaly->status === AnomalyStatus::Verified, 409, 'Anomaly is already verified');
        abort_if($anomaly->status === AnomalyStatus::Assigned, 409, 'Anomaly is already assigned');
        abort_if($anomaly->status === AnomalyStatus::InProgress, 409, 'Anomaly is already in progress');
        abort_if($anomaly->status === AnomalyStatus::Resolved, 409, 'Anomaly is already resolved');

        Anomaly::query()
            ->where('history_id', $anomaly->history_id)
            ->where('status', AnomalyStatus::Detected->value)
            ->update([
                'status' => AnomalyStatus::Verified->value,
            ]);

        return new AnomalyResource($anomaly->refresh());

    }

    public function start(Anomaly $anomaly): AnomalyResource
    {
        Gate::authorize('start', $anomaly);

        abort_if($anomaly->status === AnomalyStatus::Detected, 409, 'Anomaly is not verified');
        abort_if($anomaly->status === AnomalyStatus::Verified, 409, 'Anomaly is not assigned');
        abort_if($anomaly->status === AnomalyStatus::InProgress, 409, 'Anomaly is already in progress');
        abort_if($anomaly->status === AnomalyStatus::Resolved, 409, 'Anomaly is already resolved');

        Anomaly::query()
            ->where('history_id', $anomaly->history_id)
            ->where('status', AnomalyStatus::Assigned->value)
            ->update([
                'status' => AnomalyStatus::InProgress->value,
            ]);

        return new AnomalyResource($anomaly->refresh());
    }

    public function resolve(Anomaly $anomaly): AnomalyResource
    {
        Gate::authorize('resolve', $anomaly);

        abort_if($anomaly->status !== AnomalyStatus::InProgress, 409, 'Anomaly is not in progress');

        Anomaly::query()
            ->where('history_id', $anomaly->history_id)
            ->where('status', AnomalyStatus::InProgress->value)
            ->update([
                'status' => AnomalyStatus::Resolved->value,
                'solved_at' => now(),
            ]);

        return new AnomalyResource($anomaly->refresh());
    }

    public function destroy(Anomaly $anomaly): Response
    {
        Gate::authorize('delete', $anomaly);

        $anomaly->delete();

        return response()->noContent();
    }

    public function restore(Anomaly $anomaly): AnomalyResource
    {
        Gate::authorize('restore', $anomaly);

        $anomaly->restore();

        return new AnomalyResource($anomaly);
    }

    public function forceDelete(Anomaly $anomaly): Response
    {
        Gate::authorize('forceDelete', $anomaly);

        $anomaly->forceDelete();

        return response()->noContent();
    }
}
