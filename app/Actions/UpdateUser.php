<?php

namespace App\Actions;

use App\Models\Factory;
use App\Models\User;
use App\Notifications\RolePromotedNotification;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class UpdateUser
{
    /**
     * @param  array{name?: string, email?: string, password?: string, photo_path?: ?string, role?: string, factory_ids?: list<int>}  $attributes
     */
    public function handle(User $user, User $editor, array $attributes): User
    {
        $previousRole = $user->role;

        DB::transaction(function () use ($user, $editor, $attributes): void {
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

        if ($user->hasVerifiedEmail() && $user->role->outranks($previousRole)) {
            $user->notify(new RolePromotedNotification($user->role, $editor->enterprise->name));
        }

        return $user->load('factories.enterprise');
    }
}
