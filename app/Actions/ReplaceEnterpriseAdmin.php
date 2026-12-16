<?php

namespace App\Actions;

use App\Enums\UserRole;
use App\Models\Enterprise;
use App\Models\User;
use App\Notifications\SetPasswordNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;

class ReplaceEnterpriseAdmin
{
    /**
     * @param  array{name: string, email: string, photo_path?: ?string}  $attributes
     */
    public function handle(Enterprise $enterprise, array $attributes): Enterprise
    {
        [$enterprise, $newAdmin] = DB::transaction(function () use ($enterprise, $attributes): array {
            $enterprise = Enterprise::query()->lockForUpdate()->findOrFail($enterprise->id);

            $currentAdmin = $enterprise->owner()->withTrashed()->first();

            $newAdmin = User::create([...$attributes, 'role' => UserRole::Admin]);

            $enterprise->update(['user_id' => $newAdmin->id]);
            $enterprise->setRelation('owner', $newAdmin);

            $currentAdmin?->tokens()->delete();
            $currentAdmin?->delete();

            return [$enterprise, $newAdmin];
        });

        $newAdmin->notify(new SetPasswordNotification(
            Password::broker('invites')->createToken($newAdmin),
            role: UserRole::Admin,
            enterpriseName: $enterprise->name,
        ));

        return $enterprise;
    }
}
