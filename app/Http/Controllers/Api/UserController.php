<?php

namespace App\Http\Controllers\Api;

use App\Actions\CreateUser;
use App\Actions\SendInvite;
use App\Actions\UpdateUser;
use App\Http\Controllers\Controller;
use App\Http\Requests\IndexUserRequest;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Password;

class UserController extends Controller
{
    public function index(IndexUserRequest $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', User::class);

        return UserResource::collection(
            User::visibleTo($request->user())
                ->with(['enterprise', 'factories.enterprise'])
                ->filter($request->validated())
                ->latest()
                ->paginate(50)
                ->withQueryString()
        );
    }

    public function store(StoreUserRequest $request, CreateUser $createUser): JsonResponse
    {
        Gate::authorize('create', User::class);

        $user = $createUser->handle($request->validated());

        return (new UserResource($user))->response()->setStatusCode(201);
    }

    public function show(User $user): UserResource
    {
        Gate::authorize('view', $user);

        return new UserResource($user->load(['enterprise', 'factories.enterprise']));
    }

    public function update(UpdateUserRequest $request, User $user, UpdateUser $updateUser): UserResource
    {
        Gate::authorize('update', $user);

        return new UserResource($updateUser->handle($user, $request->user(), $request->validated()));
    }

    public function sendPasswordReset(User $user)
    {
        Gate::authorize('resetPassword', $user);

        abort_unless($user->hasVerifiedEmail(), 409, 'This user has not set a password yet. Resend the envite');

        $status = Password::broker('users')->sendResetLink(['email' => $user->email]);

        abort_if($status === Password::RESET_THROTTLED, 429, trans($status));

        return response()->noContent();

    }

    public function resendInvite(User $user, SendInvite $sendInvite): Response
    {
        Gate::authorize('resendInvite', $user);

        abort_if($user->hasVerifiedEmail(), 409, 'This user has already set a password.');

        $user->touch();

        $sendInvite->handle($user);

        return response()->noContent();
    }

    public function destroy(User $user): Response
    {
        Gate::authorize('delete', $user);

        abort_if($user->enterprise()->exists(), 409, 'This user owns an enterprise. Replace the enterprise admin first.');

        $user->tokens()->delete();

        $user->delete();

        return response()->noContent();
    }

    public function restore(User $user): UserResource
    {
        Gate::authorize('restore', $user);

        $user->restore();

        return new UserResource($user);
    }

    public function forceDelete(User $user): Response
    {
        Gate::authorize('forceDelete', $user);

        $user->forceDelete();

        return response()->noContent();
    }
}
