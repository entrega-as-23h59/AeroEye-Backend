<?php

namespace App\Actions;

use App\Models\Factory;
use App\Models\User;
use App\Notifications\EmailChangedNotification;
use App\Notifications\RolePromotedNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UpdateUser
{
    public function __construct(private SendInvite $sendInvite) {}

    /**
     * @param  array{name?: string, email?: string, password?: string, photo_path?: ?UploadedFile, role?: string, factory_ids?: list<int>}  $attributes
     */
    public function handle(User $user, User $editor, array $attributes): User
    {
        $previousRole = $user->role;
        $emailChanged = isset($attributes['email']) && $attributes['email'] !== $user->email;

        $photoChanged = array_key_exists('photo_path', $attributes);
        $previousPhoto = $user->getRawOriginal('photo_path');

        if ($photoChanged) {
            $attributes['photo_path'] = $attributes['photo_path']?->store('users', 'local');
        }

        DB::transaction(function () use ($user, $editor, $attributes, $emailChanged): void {
            if ($emailChanged) {
                Password::broker('invites')->deleteToken($user);
            }

            $user->update(Arr::except($attributes, 'factory_ids'));

            if (! array_key_exists('factory_ids', $attributes)) {
                return;
            }

            $factoryIdsHiddenFromEditor = $user->factories()
                ->withTrashed()
                ->whereNotIn('factories.id', Factory::visibleTo($editor)->select('factories.id'))
                ->pluck('factories.id')
                ->all();

            $user->factories()->sync([...$factoryIdsHiddenFromEditor, ...$attributes['factory_ids']]);
        });

        if ($photoChanged && Str::startsWith($previousPhoto ?? '', 'users/')) {
            Storage::disk('local')->delete($previousPhoto);
        }

        if ($user->hasVerifiedEmail() && $user->role->outranks($previousRole)) {
            $user->notify(new RolePromotedNotification($user->role, $editor->enterprise->name));
        }

        $user->load('factories.enterprise');

        if ($emailChanged) {
            $user->hasVerifiedEmail()
                ? $user->notify(new EmailChangedNotification)
                : $this->sendInvite->handle($user);
        }

        return $user;
    }
}
