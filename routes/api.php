<?php

use App\Http\Controllers\Api\DeviceTelemetryController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/devices')->group(function () {
    // Telemetry ingest: rate-limited to 60 requests/minute per device (by IP)
    Route::post('/telemetry', [DeviceTelemetryController::class, 'ingest'])
        ->middleware('throttle:60,1')
        ->name('api.devices.telemetry');

    // Command acknowledgment: separate, lighter throttle (30/min)
    Route::post('/commands/ack', [DeviceTelemetryController::class, 'acknowledgeCommand'])
        ->middleware('throttle:30,1')
        ->name('api.devices.commands.ack');
});
