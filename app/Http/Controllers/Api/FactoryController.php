<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AddFactoryMemberRequest;
use App\Http\Requests\StoreFactoryRequest;
use App\Http\Requests\UpdateFactoryRequest;
use App\Http\Resources\FactoryResource;
use App\Models\Factory;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class FactoryController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Factory::class);

        return FactoryResource::collection(
            Factory::visibleTo($request->user())->latest()->paginate(15)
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

    public function addMember(AddFactoryMemberRequest $request, Factory $factory): Response
    {
        Gate::authorize('addMember', $factory);

        $factory->users()->attach($request->validated('user_id'));

        return response()->noContent();
    }

    public function removeMember(Factory $factory, User $user): Response
    {
        Gate::authorize('removeMember', [$factory, $user]);

        if (! $factory->users()->whereKey($user->id)->exists()) {
            abort(404, 'This user is not a member of this factory.');
        }

        $factory->users()->detach($user->id);

        return response()->noContent();
    }

    public function destroy(Factory $factory): Response
    {
        Gate::authorize('delete', $factory);

        $factory->delete();

        return response()->noContent();
    }

    public function restore(Factory $factory): FactoryResource
    {
        Gate::authorize('restore', $factory);

        $factory->restore();

        return new FactoryResource($factory);
    }

    public function forceDelete(Factory $factory): Response
    {
        Gate::authorize('forceDelete', $factory);

        $factory->forceDelete();

        return response()->noContent();
    }
}
