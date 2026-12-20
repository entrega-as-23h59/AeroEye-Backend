<?php

namespace App\Http\Controllers\Api;

use App\Actions\CreateEnterprise;
use App\Actions\DeleteEnterprise;
use App\Actions\ReplaceEnterpriseAdmin;
use App\Actions\RestoreEnterprise;
use App\Http\Controllers\Controller;
use App\Http\Requests\IndexEnterpriseRequest;
use App\Http\Requests\ReplaceAdminRequest;
use App\Http\Requests\StoreEnterpriseRequest;
use App\Http\Requests\UpdateEnterpriseRequest;
use App\Http\Resources\EnterpriseResource;
use App\Models\Enterprise;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class EnterpriseController extends Controller
{
    public function index(IndexEnterpriseRequest $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Enterprise::class);

        return EnterpriseResource::collection(
            Enterprise::visibleTo($request->user())
                ->filter($request->validated())
                ->latest()
                ->paginate(50)
                ->withQueryString()
        );
    }

    public function store(StoreEnterpriseRequest $request, CreateEnterprise $createEnterprise): JsonResponse
    {
        Gate::authorize('create', Enterprise::class);

        $enterprise = $createEnterprise->handle($request->validated());

        return (new EnterpriseResource($enterprise))->response()->setStatusCode(201);
    }

    public function show(Enterprise $enterprise): EnterpriseResource
    {
        Gate::authorize('view', $enterprise);

        return new EnterpriseResource($enterprise);
    }

    public function update(UpdateEnterpriseRequest $request, Enterprise $enterprise): EnterpriseResource
    {
        Gate::authorize('update', $enterprise);

        $data = $request->validated();
        $previousLogo = $enterprise->logo_path;

        if ($request->hasFile('logo_path')) {
            $data['logo_path'] = $request->file('logo_path')->store('enterprises', 'local');
        }

        $enterprise->update($data);

        if ($enterprise->wasChanged('logo_path') && str_starts_with($previousLogo ?? '', 'enterprises/')) {
            Storage::disk('local')->delete($previousLogo);
        }

        return new EnterpriseResource($enterprise);
    }

    public function destroy(Enterprise $enterprise, DeleteEnterprise $deleteEnterprise): Response
    {
        Gate::authorize('delete', $enterprise);

        $deleteEnterprise->handle($enterprise);

        return response()->noContent();
    }

    public function replaceAdmin(ReplaceAdminRequest $request, Enterprise $enterprise, ReplaceEnterpriseAdmin $replaceEnterpriseAdmin): EnterpriseResource
    {
        Gate::authorize('replaceAdmin', $enterprise);

        return new EnterpriseResource(
            $replaceEnterpriseAdmin->handle($enterprise, $request->validated())
        );
    }

    public function restore(Enterprise $enterprise, RestoreEnterprise $restoreEnterprise): EnterpriseResource
    {
        Gate::authorize('restore', $enterprise);

        $restoreEnterprise->handle($enterprise);

        return new EnterpriseResource($enterprise);
    }

    public function forceDelete(Enterprise $enterprise): Response
    {
        Gate::authorize('forceDelete', $enterprise);

        $enterprise->forceDelete();

        return response()->noContent();
    }
}
