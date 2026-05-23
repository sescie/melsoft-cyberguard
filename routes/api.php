<?php

use App\Http\Controllers\Api\EnterpriseSystemController;
use App\Http\Controllers\Api\EventIngestController;
use App\Http\Controllers\Api\SecurityEventController;
use App\Http\Controllers\Api\SecurityAlertController;
use App\Http\Controllers\Api\IpAddressController;
use App\Http\Controllers\Api\StatsController;
use App\Http\Controllers\Api\UserActivityController;
use App\Http\Middleware\ValidateIngestToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// ─── Authenticated Admin API ───────────────────────────────────────────────
Route::middleware('auth:sanctum')->group(function () {

    Route::get('/user', fn(Request $r) => $r->user());

    // Dashboard stats
    Route::get('/stats', [StatsController::class, 'index']);

    // Enterprise Systems management
    Route::get('/systems',                               [EnterpriseSystemController::class, 'index']);
    Route::post('/systems',                              [EnterpriseSystemController::class, 'store']);
    Route::get('/systems/{enterpriseSystem}',            [EnterpriseSystemController::class, 'show']);
    Route::put('/systems/{enterpriseSystem}',            [EnterpriseSystemController::class, 'update']);
    Route::delete('/systems/{enterpriseSystem}',         [EnterpriseSystemController::class, 'destroy']);
    Route::post('/systems/{enterpriseSystem}/rotate-key',[EnterpriseSystemController::class, 'rotateKey']);
    Route::post('/systems/{enterpriseSystem}/suspend',   [EnterpriseSystemController::class, 'suspend']);
    Route::post('/systems/{enterpriseSystem}/activate',  [EnterpriseSystemController::class, 'activate']);
    Route::get('/systems/{enterpriseSystem}/stats',      [EnterpriseSystemController::class, 'stats']);

    // Security Events
    Route::get('/events',                    [SecurityEventController::class, 'index']);
    Route::get('/events/{securityEvent}',    [SecurityEventController::class, 'show']);

    // Security Alerts
    Route::get('/alerts',                           [SecurityAlertController::class, 'index']);
    Route::get('/alerts/{securityAlert}',           [SecurityAlertController::class, 'show']);
    Route::patch('/alerts/{securityAlert}/resolve', [SecurityAlertController::class, 'resolve']);
    Route::post('/alerts/resolve-all',              [SecurityAlertController::class, 'resolveAll']);

    // IP Addresses
    Route::get('/ip-addresses',            [IpAddressController::class, 'index']);
    Route::post('/ip-addresses/block',     [IpAddressController::class, 'block']);
    Route::post('/ip-addresses/unblock',   [IpAddressController::class, 'unblock']);

    // User Activity
    Route::get('/users/activity', [UserActivityController::class, 'index']);
});

// ─── Ingest API (per-system secret key auth) ──────────────────────────────
Route::middleware(ValidateIngestToken::class)->group(function () {
    Route::post('/ingest/event', [EventIngestController::class, 'store']);
});
