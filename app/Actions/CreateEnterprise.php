<?php

namespace App\Actions;

use App\Enums\UserRole;
use App\Models\Enterprise;
use App\Models\User;
use App\Notifications\SetPasswordNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;

class CreateEnterprise
{
    /**
     * @param  array{name: string, code: string, logo_path?: ?UploadedFile, description?: ?string, admin: array{name: string, email: string, photo_path?: ?UploadedFile}}  $attributes
     */
    public function handle(array $attributes): Enterprise
    {
        $enterprise = DB::transaction(function () use ($attributes): Enterprise {
            $admin = User::create([
                ...$attributes['admin'],
                'photo_path' => ($attributes['admin']['photo_path'] ?? null)?->store('users', 'local'),
                'role' => UserRole::Admin,
            ]);

            return Enterprise::create([
                ...Arr::except($attributes, 'admin'),
                'logo_path' => ($attributes['logo_path'] ?? null)?->store('enterprises', 'local'),
                'user_id' => $admin->id,
            ]);
        });

        $enterprise->owner->notify(new SetPasswordNotification(
            Password::broker('invites')->createToken($enterprise->owner),
            role: UserRole::Admin,
            enterpriseName: $enterprise->name,
        ));

        return $enterprise;
    }
}
