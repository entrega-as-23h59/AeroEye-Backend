<?php

use Illuminate\Support\Facades\Broadcast;
use App\Models\Factory;
use App\Models\User;
use App\Models\Drone;

Broadcast::channel('factories.{factory}', fn (User|Drone $actor, Factory $factory) =>
    $actor instanceof User && Factory::visibleTo($actor)->whereKey($factory->id)->exists()
);

Broadcast::channel('drones.{drone}.commands', fn (User|Drone $actor, Drone $drone) =>
    $actor instanceof Drone ? $actor->is($drone) : $actor->can('control', $drone)
);
