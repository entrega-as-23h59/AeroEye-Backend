<?php

use App\Enums\UserRole;
use App\Models\Drone;
use App\Models\Enterprise;
use App\Models\Factory as FactoryModel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('allows an enterprise admin to watch drones in their enterprise factories', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $enterprise = Enterprise::factory()->create(['user_id' => $admin->id]);
    $factory = FactoryModel::factory()->create(['enterprise_id' => $enterprise->id]);
    $drone = Drone::factory()->create(['factory_id' => $factory->id]);

    $response = $this->actingAs($admin, 'sanctum')
        ->getJson("/api/drone/{$drone->id}/stream");

    $response->assertOk()
        ->assertJsonPath('drone_id', $drone->id);
});

it('forbids an enterprise admin from watching another enterprise drone', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $otherEnterprise = Enterprise::factory()->create();
    $factory = FactoryModel::factory()->create(['enterprise_id' => $otherEnterprise->id]);
    $drone = Drone::factory()->create(['factory_id' => $factory->id]);

    $response = $this->actingAs($admin, 'sanctum')
        ->getJson("/api/drone/{$drone->id}/stream");

    $response->assertForbidden();
});

it('returns forbidden for a user without an anomaly on the drone', function () {
    $user = User::factory()->create(['role' => UserRole::Operator]);
    $drone = Drone::factory()->create();

    $response = $this->actingAs($user, 'sanctum')
        ->getJson("/api/drone/{$drone->id}/stream");

    $response->assertForbidden();
});
