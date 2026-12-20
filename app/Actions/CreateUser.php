<?php

namespace App\Actions;

use App\Models\User;
use App\Notifications\SetPasswordNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;

class CreateUser
{
    /**
     * @param  array{name: string, email: string, role: string, photo_path?: ?UploadedFile, factory_ids: list<int>}  $attributes
     */
    public function handle(array $attributes): User
    {
        $user = DB::transaction(function () use ($attributes): User {
            $user = User::create([
                ...Arr::except($attributes, 'factory_ids'),
                'photo_path' => ($attributes['photo_path'] ?? null)?->store('users', 'local'),
            ]);

            $user->factories()->attach($attributes['factory_ids']);

            return $user;
        });

        $user->load('factories.enterprise');

        $user->notify(new SetPasswordNotification(
            Password::broker('invites')->createToken($user),
            role: $user->role,
            enterpriseName: $user->factories->first()->enterprise->name,
            factoryNames: $user->factories->pluck('name')->all(),
        ));

        return $user;
    }
}
