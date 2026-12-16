<?php

use App\Http\Controllers\Api\AnomalyController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DroneController;
use App\Http\Controllers\Api\EnterpriseController;
use App\Http\Controllers\Api\FactoryController;
use App\Http\Controllers\Api\HistoryController;
use App\Http\Controllers\Api\MachineController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::post('/set-password', [AuthController::class, 'setPassword'])
    ->middleware('throttle:6,1')
    ->name('set-password');

Route::post('/reset-password', [AuthController::class, 'resetPassword'])
    ->middleware('throttle:6,1')
    ->name('reset-password');

Route::middleware(['auth:sanctum', 'user'])->group(function () {
    Route::get('/me', fn (Request $request) => $request->user());
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::apiResources([
        'enterprises' => EnterpriseController::class,
        'factories' => FactoryController::class,
        'machines' => MachineController::class,
        'drones' => DroneController::class,
        'users' => UserController::class,
    ]);

    Route::apiResource('history', HistoryController::class)->except('store');
    Route::apiResource('anomalies', AnomalyController::class)->except('store');

    Route::post('enterprises/{enterprise}/replace-admin', [EnterpriseController::class, 'replaceAdmin'])
        ->name('enterprises.members.store');
    Route::patch('enterprises/{enterprise}/restore', [EnterpriseController::class, 'restore'])
        ->withTrashed()
        ->name('enterprises.restore');
    Route::delete('enterprises/{enterprise}/force', [EnterpriseController::class, 'forceDelete'])
        ->withTrashed()
        ->name('enterprises.force-delete');

    Route::post('factories/{factory}/users', [FactoryController::class, 'addMember'])
        ->name('factories.members.store');
    Route::delete('factories/{factory}/users/{user}', [FactoryController::class, 'removeMember'])
        ->name('factories.members.destroy');
    Route::patch('factories/{factory}/restore', [FactoryController::class, 'restore'])
        ->withTrashed()
        ->name('factories.restore');
    Route::delete('factories/{factory}/force', [FactoryController::class, 'forceDelete'])
        ->withTrashed()
        ->name('factories.force-delete');

    Route::patch('machines/{machine}/restore', [MachineController::class, 'restore'])
        ->withTrashed()
        ->name('machines.restore');
    Route::delete('machines/{machine}/force', [MachineController::class, 'forceDelete'])
        ->withTrashed()
        ->name('machines.force-delete');

    Route::patch('drones/{drone}/activate', [DroneController::class, 'activate'])
        ->name('drones.activate');
    Route::patch('drones/{drone}/deactivate', [DroneController::class, 'deactivate'])
        ->name('drones.deactivate');
    Route::patch('drones/{drone}/restore', [DroneController::class, 'restore'])
        ->withTrashed()
        ->name('drones.restore');
    Route::delete('drones/{drone}/force', [DroneController::class, 'forceDelete'])
        ->withTrashed()
        ->name('drones.force-delete');

    Route::patch('history/{history}/restore', [HistoryController::class, 'restore'])
        ->withTrashed()
        ->name('history.restore');
    Route::delete('history/{history}/force', [HistoryController::class, 'forceDelete'])
        ->withTrashed()
        ->name('history.force-delete');

    Route::patch('anomalies/{anomaly}/verify', [AnomalyController::class, 'verify'])
        ->name('anomalies.verify');
    Route::patch('anomalies/{anomaly}/assign', [AnomalyController::class, 'assign'])
        ->name('anomalies.assign');
    Route::patch('anomalies/{anomaly}/unassign', [AnomalyController::class, 'unassign'])
        ->name('anomalies.unassign');
    Route::patch('anomalies/{anomaly}/start', [AnomalyController::class, 'start'])
        ->name('anomalies.start');
    Route::patch('anomalies/{anomaly}/resolve', [AnomalyController::class, 'resolve'])
        ->name('anomalies.resolve');
    Route::patch('anomalies/{anomaly}/restore', [AnomalyController::class, 'restore'])
        ->withTrashed()
        ->name('anomalies.restore');
    Route::delete('anomalies/{anomaly}/force', [AnomalyController::class, 'forceDelete'])
        ->withTrashed()
        ->name('anomalies.force-delete');

    Route::patch('users/{user}/role', [UserController::class, 'changeRole'])
        ->name('users.change-role');
    Route::post('users/{user}/resend-invite', [UserController::class, 'resendInvite'])
        ->name('users.resend-invite');
    Route::post('users/{user}/send-password-reset', [UserController::class, 'sendPasswordReset'])
        ->name('users.send-password-reset');
    Route::patch('users/{user}/restore', [UserController::class, 'restore'])
        ->withTrashed()
        ->name('users.restore');
    Route::delete('users/{user}/force', [UserController::class, 'forceDelete'])
        ->withTrashed()
        ->name('users.force-delete');
});

Route::middleware(['auth:sanctum', 'drone'])->group(function () {
    Route::post('history', [HistoryController::class, 'store'])
        ->middleware('throttle:60,1')
        ->name('history.store');
});
