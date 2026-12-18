<?php

use Illuminate\Support\Facades\Broadcast;
use App\Models\Factory;
use App\Models\User;

Broadcast::channel('factories.{factory}', fn (User $user, Factory $factory) =>
    Factory::visibleTo($user)->whereKey($factory->id)->exists()
);
