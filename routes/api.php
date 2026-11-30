<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CarrierApiController;
use App\Http\Controllers\Api\ExceptionApiController;
use App\Http\Controllers\Api\LocationApiController;
use App\Http\Controllers\Api\ShipmentApiController;
use App\Http\Controllers\Api\WeatherApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| CargoTrace RESTful API Routes (Rubric Standard & V1 Dual-Mode)
|--------------------------------------------------------------------------
| Conforms strictly to the Web Programming 2 Final Project grading rubric:
| - Auth: POST /api/register, POST /api/login, POST /api/logout, GET /api/user
| - Shipments: GET/POST /api/shipments, GET/PUT/PATCH/DELETE /api/shipments/{id}, GET/POST /api/shipments/{id}/tracking
| - Related: GET/POST /api/carriers, GET/POST /api/locations, GET/POST /api/shipments/{id}/exceptions, PATCH /api/exceptions/{id}
*/

// ==========================================
// 1. Standard Rubric Routes (Top-level /api)
// ==========================================

// Public Authentication
Route::post('/register', [AuthController::class, 'register'])->name('api.register');
Route::post('/login', [AuthController::class, 'login'])->name('api.login');

// Public Weather & Geocoding Telemetry
Route::get('/weather', [WeatherApiController::class, 'show'])->name('api.weather');

// Authenticated Endpoints (Sanctum)
Route::middleware('auth:sanctum')->group(function () {
    // Identity & Session
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');
    Route::get('/user', [AuthController::class, 'user'])->name('api.user');

    // Shipments Resource & Lifecycle
    Route::get('/shipments', [ShipmentApiController::class, 'index'])->name('api.shipments.index');
    Route::post('/shipments', [ShipmentApiController::class, 'store'])->name('api.shipments.store');
    Route::get('/shipments/{id}', [ShipmentApiController::class, 'show'])->name('api.shipments.show');
    Route::put('/shipments/{id}', [ShipmentApiController::class, 'update'])->name('api.shipments.update.put');
    Route::patch('/shipments/{id}', [ShipmentApiController::class, 'update'])->name('api.shipments.update');
    Route::delete('/shipments/{id}', [ShipmentApiController::class, 'destroy'])->name('api.shipments.destroy');

    // Tracking Events for Shipment
    Route::get('/shipments/{id}/tracking', [ShipmentApiController::class, 'tracking'])->name('api.shipments.tracking.index');
    Route::post('/shipments/{id}/tracking', [ShipmentApiController::class, 'appendTracking'])->name('api.shipments.tracking.store');

    // Carriers Master Data
    Route::get('/carriers', [CarrierApiController::class, 'index'])->name('api.carriers.index');
    Route::post('/carriers', [CarrierApiController::class, 'store'])->name('api.carriers.store');
    Route::get('/carriers/{id}', [CarrierApiController::class, 'show'])->name('api.carriers.show');

    // Locations Master Data
    Route::get('/locations', [LocationApiController::class, 'index'])->name('api.locations.index');
    Route::post('/locations', [LocationApiController::class, 'store'])->name('api.locations.store');
    Route::get('/locations/{id}', [LocationApiController::class, 'show'])->name('api.locations.show');

    // Shipment Exceptions
    Route::get('/shipments/{id}/exceptions', [ShipmentApiController::class, 'exceptions'])->name('api.shipments.exceptions.index');
    Route::post('/shipments/{id}/exceptions', [ShipmentApiController::class, 'storeException'])->name('api.shipments.exceptions.store');
    Route::patch('/exceptions/{id}', [ExceptionApiController::class, 'update'])->name('api.exceptions.update');
});

// ==========================================
// 2. Legacy / V1 Namespaced Endpoints
// ==========================================
Route::prefix('v1')->group(function () {
    Route::post('/auth/token', [AuthController::class, 'token'])->name('api.v1.auth.token');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/auth/revoke', [AuthController::class, 'revoke'])->name('api.v1.auth.revoke');
        Route::get('/auth/me', [AuthController::class, 'me'])->name('api.v1.auth.me');

        Route::get('/carriers', [CarrierApiController::class, 'index'])->name('api.v1.carriers.index');
        Route::get('/locations', [LocationApiController::class, 'index'])->name('api.v1.locations.index');

        Route::get('/shipments', [ShipmentApiController::class, 'index'])->name('api.v1.shipments.index');
        Route::post('/shipments', [ShipmentApiController::class, 'store'])->name('api.v1.shipments.store');
        Route::get('/shipments/{shipment_number}', [ShipmentApiController::class, 'show'])->name('api.v1.shipments.show');
        Route::post('/shipments/{shipment_number}/events', [ShipmentApiController::class, 'appendEvent'])->name('api.v1.shipments.events.store');
    });
});
