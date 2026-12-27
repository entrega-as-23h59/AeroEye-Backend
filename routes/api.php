<?php

use App\Http\Controllers\Api\AnomalyController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DroneController;
use App\Http\Controllers\Api\EnterpriseController;
use App\Http\Controllers\Api\FactoryController;
use App\Http\Controllers\Api\HistoryController;
use App\Http\Controllers\Api\MachineController;
use App\Http\Controllers\Api\MediaMtxAuthController;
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

Route::middleware(['auth:sanctum', 'drone'])->group(function () {
    Route::post('drones/ping', [DroneController::class, 'ping'])
        ->name('drones.ping');
    Route::post('history', [HistoryController::class, 'store'])
        ->middleware('throttle:60,1')
        ->name('history.store');
    Route::get('drones/stream', [MediaMtxAuthController::class, 'drone'])
        ->name('drones.self.stream');
});

Route::middleware(['auth:sanctum', 'user'])->group(function () {
    Route::get('/me', fn (Request $request) => $request->user());
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('dashboard/summary', [DashboardController::class, 'summary'])
        ->name('dashboard.summary');

    Route::apiResources([
        'enterprises' => EnterpriseController::class,
        'factories' => FactoryController::class,
        'machines' => MachineController::class,
        'drones' => DroneController::class,
        'users' => UserController::class,
    ]);

    Route::apiResource('history', HistoryController::class)->except('store');
    Route::apiResource('anomalies', AnomalyController::class)->except('store');
    Route::get('anomalies/{anomaly}/annotations', [AnomalyController::class, 'annotations'])
        ->name('anomalies.annotations');

    Route::post('enterprises/{enterprise}/replace-admin', [EnterpriseController::class, 'replaceAdmin'])
        ->name('enterprises.replace-admin');
    Route::patch('enterprises/{enterprise}/restore', [EnterpriseController::class, 'restore'])
        ->withTrashed()
        ->name('enterprises.restore');
    Route::delete('enterprises/{enterprise}/force', [EnterpriseController::class, 'forceDelete'])
        ->withTrashed()
        ->name('enterprises.force-delete');

    Route::patch('factories/{factory}/restore', [FactoryController::class, 'restore'])
        ->withTrashed()
        ->name('factories.restore');
    Route::delete('factories/{factory}/force', [FactoryController::class, 'forceDelete'])
        ->withTrashed()
        ->name('factories.force-delete');

    Route::get('machines/{machine}/charts', [MachineController::class, 'charts'])
        ->name('machines.charts');
    Route::patch('machines/{machine}/restore', [MachineController::class, 'restore'])
        ->withTrashed()
        ->name('machines.restore');
    Route::delete('machines/{machine}/force', [MachineController::class, 'forceDelete'])
        ->withTrashed()
        ->name('machines.force-delete');
    Route::post('drones/{drone}/token', [DroneController::class, 'issueToken'])
        ->name('drones.token.issue');
    Route::delete('drones/{drone}/token', [DroneController::class, 'revokeToken'])
        ->name('drones.token.revoke');
    Route::patch('drones/{drone}/restore', [DroneController::class, 'restore'])
        ->withTrashed()
        ->name('drones.restore');
    Route::delete('drones/{drone}/force', [DroneController::class, 'forceDelete'])
        ->withTrashed()
        ->name('drones.force-delete');

    Route::get('/drones/{drone}/stream', [MediaMtxAuthController::class, 'stream'])
        ->name('drones.stream');

    Route::patch('history/{history}/restore', [HistoryController::class, 'restore'])
        ->withTrashed()
        ->name('history.restore');
    Route::delete('history/{history}/force', [HistoryController::class, 'forceDelete'])
        ->withTrashed()
        ->name('history.force-delete');

    Route::patch('anomalies/{anomaly}/verify', [AnomalyController::class, 'verify'])
        ->name('anomalies.verify');
    Route::patch('anomalies/{anomaly}/unverify', [AnomalyController::class, 'unverify'])
        ->name('anomalies.unverify');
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

Route::post('drones/token/refresh', [DroneController::class, 'refreshToken'])
    ->middleware(['auth:sanctum', 'throttle:10,1'])
    ->name('drones.token.refresh');

// mediamtx internal route
Route::post('/mediamtx/auth', [MediaMtxAuthController::class, 'authenticate'])
    ->name('mediamtx.auth');
