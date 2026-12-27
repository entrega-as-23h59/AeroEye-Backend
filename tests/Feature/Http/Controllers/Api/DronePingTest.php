<?php

use App\Models\Drone;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('records a ping from a drone', function () {
    $drone = Drone::factory()->create(['is_active' => false, 'last_ping' => null, 'battery_level' => 10]);

    $this->withToken($drone->issueTokens()['token'])
        ->postJson('/api/drones/ping', [
            'ping' => 'ping',
            'timestamp' => now()->toIso8601String(),
            'battery_level' => 55,
        ])
        ->assertOk()
        ->assertJson(['message' => 'Pong']);

    $drone->refresh();

    expect($drone->battery_level)->toBe(55)
        ->and($drone->is_active)->toBeTrue()
        ->and($drone->last_ping)->not->toBeNull();
});

it('rejects a ping without a token', function () {
    $this->postJson('/api/drones/ping')->assertUnauthorized();
});
