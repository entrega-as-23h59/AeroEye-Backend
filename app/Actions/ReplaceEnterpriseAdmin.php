<?php

namespace App\Actions;

use App\Enums\UserRole;
use App\Models\Enterprise;
use App\Models\User;
use App\Notifications\RolePromotedNotification;
use App\Notifications\SetPasswordNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class ReplaceEnterpriseAdmin
{
    /**
     * @param  array{name: string, email: string, photo_path?: ?UploadedFile}  $attributes
     */
    public function handle(Enterprise $enterprise, array $attributes): Enterprise
    {
        [$enterprise, $newAdmin] = DB::transaction(function () use ($enterprise, $attributes): array {
            $enterprise = Enterprise::query()->lockForUpdate()->findOrFail($enterprise->id);

            $currentAdmin = $enterprise->owner()->withTrashed()->first();

            $existingUser = User::withTrashed()
                ->where('email', $attributes['email'])
                ->lockForUpdate()
                ->first();

            if ($existingUser !== null && ! $this->canBePromoted($existingUser, $enterprise)) {
                throw ValidationException::withMessages([
                    'email' => 'This user cannot be promoted to admin of this enterprise.',
                ]);
            }

            if ($existingUser !== null) {
                $existingUser->factories()->detach();
                $existingUser->update(['role' => UserRole::Admin]);
            }

            $newAdmin = $existingUser ?? User::create([
                ...$attributes,
                'photo_path' => ($attributes['photo_path'] ?? null)?->store('users', 'local'),
                'role' => UserRole::Admin,
            ]);

            $enterprise->update(['user_id' => $newAdmin->id]);
            $enterprise->setRelation('owner', $newAdmin);

            if ($currentAdmin !== null) {
                Password::broker('invites')->deleteToken($currentAdmin);
                $currentAdmin->tokens()->delete();

                $currentAdmin->hasVerifiedEmail()
                    ? $currentAdmin->delete()
                    : $currentAdmin->forceDelete();
            }

            return [$enterprise, $newAdmin];
        });

        if ($newAdmin->hasVerifiedEmail()) {
            $newAdmin->notify(new RolePromotedNotification(UserRole::Admin, $enterprise->name));
        } else {
            $newAdmin->notify(new SetPasswordNotification(
                Password::broker('invites')->createToken($newAdmin),
                role: UserRole::Admin,
                enterpriseName: $enterprise->name,
            ));
        }

        return $enterprise;
    }

    private function canBePromoted(User $user, Enterprise $enterprise): bool
    {
        return ! $user->trashed()
            && $user->hasRole(UserRole::Manager, UserRole::Operator)
            && $user->factories()->where('enterprise_id', $enterprise->id)->exists();
    }
}
