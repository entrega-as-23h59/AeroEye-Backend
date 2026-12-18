<?php

namespace App\Actions;

use App\Models\User;
use App\Notifications\SetPasswordNotification;
use Illuminate\Support\Facades\Password;

class SendInvite
{
    public function handle(User $user): void
    {
        $user->notify(new SetPasswordNotification(
            Password::broker('invites')->createToken($user),
            role: $user->role,
            enterpriseName: $user->enterprise?->name ?? $user->factories->first()?->enterprise->name,
            factoryNames: $user->factories->pluck('name')->all(),
        ));
    }
}
