<?php

namespace App\Actions;

use App\Enums\UserRole;
use App\Models\Enterprise;
use App\Models\User;
use App\Notifications\SetPasswordNotification;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;

class CreateEnterprise
{
    /**
     * @param  array{name: string, code: string, logo_path?: ?string, description?: ?string, admin: array{name: string, email: string, photo_path?: ?string}}  $attributes
     */
    public function handle(array $attributes): Enterprise
    {
        $enterprise = DB::transaction(function () use ($attributes): Enterprise {
            $admin = User::create([...$attributes['admin'], 'role' => UserRole::Admin]);

            return Enterprise::create([...Arr::except($attributes, 'admin'), 'user_id' => $admin->id]);
        });

        $enterprise->owner->notify(new SetPasswordNotification(
            Password::broker('invites')->createToken($enterprise->owner),
            role: UserRole::Admin,
            enterpriseName: $enterprise->name,
        ));

        return $enterprise;
    }
}
