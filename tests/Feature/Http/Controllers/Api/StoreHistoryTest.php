<?php

use App\Enums\UserRole;
use App\Models\Drone;
use App\Models\Enterprise;
use App\Models\Factory as FactoryModel;
use App\Models\History;
use App\Models\Machine;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function sendHistory(Drone $drone, Machine $machine, array $readings)
{
    return test()->withToken($drone->issueTokens()['token'])->postJson('/api/history', [
        'machine_id' => $machine->id,
        'recorded_at' => now()->toIso8601String(),
        ...$readings,
    ]);
}

it('accepts missing sensor readings', function (array $readings) {
    $drone = Drone::factory()->create();
    $machine = Machine::factory()->create(['factory_id' => $drone->factory_id]);

    sendHistory($drone, $machine, $readings)->assertSuccessful();

    $this->assertDatabaseHas('history', [
        'machine_id' => $machine->id,
        'registered_temperature' => History::NO_READING,
        'registered_noise' => History::NO_READING,
    ]);
    $this->assertDatabaseCount('anomalies', 0);

    $history = History::sole();
    expect($history->registered_temperature)->toBeNull()
        ->and($history->registered_noise)->toBeNull();
})->with([
    'null' => [['registered_temperature' => null, 'registered_noise' => null]],
    'absent' => [[]],
]);

it('keeps real readings', function () {
    $drone = Drone::factory()->create();
    $machine = Machine::factory()->create(['factory_id' => $drone->factory_id]);

    sendHistory($drone, $machine, ['registered_temperature' => 0, 'registered_noise' => 45.5])->assertSuccessful();

    $history = History::sole();
    expect($history->registered_temperature)->toBe(0.0)
        ->and($history->registered_noise)->toBe(45.5);
});

it('ignores missing readings in the machine averages', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $enterprise = Enterprise::factory()->create(['user_id' => $admin->id]);
    $factory = FactoryModel::factory()->create(['enterprise_id' => $enterprise->id]);
    $drone = Drone::factory()->create(['factory_id' => $factory->id]);
    $machine = Machine::factory()->create(['factory_id' => $factory->id]);

    foreach ([20, 22, null] as $temperature) {
        History::factory()->create([
            'drone_id' => $drone->id,
            'machine_id' => $machine->id,
            'registered_temperature' => $temperature,
            'registered_noise' => null,
            'recorded_at' => now(),
        ]);
    }

    $response = $this->actingAs($admin, 'sanctum')
        ->getJson("/api/machines/{$machine->id}/charts")
        ->assertOk();

    expect($response->json('temperatures.6'))->toEqual(21)
        ->and($response->json('noises.6'))->toBeNull();
});
