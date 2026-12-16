<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChangeUserRoleRequest;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Notifications\RolePromotedNotification;
use App\Notifications\SetPasswordNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Password;

class UserController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', User::class);

        return UserResource::collection(
            User::visibleTo($request->user())->latest()->paginate(15)
        );
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        Gate::authorize('create', User::class);

        $user = User::create($request->validated());

        $creator = $request->user();

        $user->notify(new SetPasswordNotification(
            Password::broker('invites')->createToken($user),
            role: $user->role,
            enterpriseName: $creator->enterprise?->name ?? $creator->factories->first()?->enterprise->name,
        ));

        return (new UserResource($user))->response()->setStatusCode(201);
    }

    public function show(User $user): UserResource
    {
        Gate::authorize('view', $user);

        return new UserResource($user);
    }

    public function update(UpdateUserRequest $request, User $user): UserResource
    {
        Gate::authorize('update', $user);

        $user->update($request->validated());

        return new UserResource($user);
    }

    public function changeRole(ChangeUserRoleRequest $request, User $user): UserResource
    {
        Gate::authorize('changeRole', $user);

        $previousRole = $user->role;

        $user->update(['role' => $request->validated('role')]);

        if ($user->hasVerifiedEmail() && $user->role->outranks($previousRole)) {
            $user->notify(new RolePromotedNotification(
                $user->role,
                $user->factories->first()->enterprise->name,
            ));
        }

        return new UserResource($user);
    }
    public function sendPasswordReset(User $user)
    {
        Gate::authorize('resetPassword', $user);

        abort_unless($user->hasVerifiedEmail(), 409, 'This user has not set a password yet. Resend the envite');

        $status = Password::broker('users')->sendResetLink(['email' => $user->email]);

        abort_if($status === Password::RESET_THROTTLED, 429, trans($status));

        return response()->noContent();

    }

    public function resendInvite(User $user): Response
    {
        Gate::authorize('resendInvite', $user);

        abort_if($user->hasVerifiedEmail(), 409, 'This user has already set a password.');

        $user->touch();

        $user->notify(new SetPasswordNotification(
            Password::broker('invites')->createToken($user),
            role: $user->role,
            enterpriseName: $user->enterprise?->name ?? $user->factories->first()?->enterprise->name,
            factoryNames: $user->factories->pluck('name')->all(),
        ));

        return response()->noContent();
    }

    public function destroy(User $user): Response
    {
        Gate::authorize('delete', $user);

        abort_if($user->enterprise()->exists(), 409, 'This user owns an enterprise. Replace the enterprise admin first.');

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
