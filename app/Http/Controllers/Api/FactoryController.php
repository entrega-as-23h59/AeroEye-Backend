<?php

namespace App\Http\Controllers\Api;

use App\Actions\DeleteFactory;
use App\Actions\RestoreFactory;
use App\Http\Controllers\Controller;
use App\Http\Requests\IndexFactoryRequest;
use App\Http\Requests\StoreFactoryRequest;
use App\Http\Requests\UpdateFactoryRequest;
use App\Http\Resources\FactoryResource;
use App\Models\Factory;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class FactoryController extends Controller
{
    public function index(IndexFactoryRequest $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Factory::class);

        return FactoryResource::collection(
            Factory::visibleTo($request->user())
                ->filter($request->validated())
                ->latest()
                ->paginate(50)
                ->withQueryString()
        );
    }

    public function store(StoreFactoryRequest $request): JsonResponse
    {
        Gate::authorize('create', Factory::class);
        $enterprise = $request->user()->enterprise;

        abort_if($enterprise === null, Response::HTTP_FORBIDDEN);

        $factory = $enterprise->factories()->create($request->validated());

        return (new FactoryResource($factory))->response()->setStatusCode(201);
    }

    public function show(Factory $factory): FactoryResource
    {
        Gate::authorize('view', $factory);

        return new FactoryResource($factory);
    }

    public function update(UpdateFactoryRequest $request, Factory $factory): FactoryResource
    {
        Gate::authorize('update', $factory);

        $factory->update($request->validated());

        return new FactoryResource($factory);
    }

    public function destroy(Factory $factory, DeleteFactory $deleteFactory): Response
    {
        Gate::authorize('delete', $factory);

        $deleteFactory->handle($factory);

        return response()->noContent();
    }

    public function restore(Factory $factory, RestoreFactory $restoreFactory): FactoryResource
    {
        Gate::authorize('restore', $factory);

        $restoreFactory->handle($factory);

        return new FactoryResource($factory);
    }

    public function forceDelete(Factory $factory): Response
    {
        Gate::authorize('forceDelete', $factory);

        $factory->forceDelete();

        return response()->noContent();
    }
}
