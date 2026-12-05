<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AiCopilotController;
use App\Http\Controllers\AccountSettingsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CalculatorController;
use App\Http\Controllers\CarrierController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\ShipmentExceptionController;
use App\Http\Controllers\TrackingEventController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public & Authentication Routes
|--------------------------------------------------------------------------
*/
Route::get('/maintenance', [LandingController::class, 'maintenance'])->name('maintenance');
Route::get('/', [LandingController::class, 'index'])->name('landing');
Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');
Route::get('/track-public', [LandingController::class, 'trackPublic'])->middleware('throttle:30,1')->name('public.track');
Route::get('/estimate-tariff', [LandingController::class, 'estimateTariff'])->middleware('throttle:30,1')->name('public.estimate');
Route::post('/copilot/query', [AiCopilotController::class, 'query'])->middleware('throttle:60,1')->name('copilot.query');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/auth/{provider}', [AuthController::class, 'socialLogin'])->name('auth.social');

    Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.attempt');

    Route::get('/forgot-password', [AuthController::class, 'showForgotPasswordForm'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLinkEmail'])->middleware('throttle:5,1')->name('password.email');

    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPasswordForm'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:10,1')->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Authenticated Application Routes
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/account/settings', [AccountSettingsController::class, 'edit'])->name('account.settings');
    Route::put('/account/profile', [AccountSettingsController::class, 'updateProfile'])->middleware('throttle:20,1')->name('account.profile.update');
    Route::put('/account/password', [AccountSettingsController::class, 'updatePassword'])->middleware('throttle:6,1')->name('account.password.update');

    // In-App Notifications
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read_all');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');

    // Shipments: Common visibility (index & show) with controller-level customer isolation
    Route::get('/shipments', [ShipmentController::class, 'index'])->name('shipments.index');
    Route::get('/shipments/export', [ShipmentController::class, 'export'])->name('shipments.export');
    Route::get('/shipments/{shipment}', [ShipmentController::class, 'show'])->name('shipments.show')->whereNumber('shipment');
    Route::get('/shipments/{shipment}/export-manifest', [ShipmentController::class, 'exportManifest'])->name('shipments.export_manifest')->whereNumber('shipment');

    // Centralized e-Bill of Lading Documents Hub
    Route::get('/documents', [DocumentController::class, 'index'])->name('documents.index');

    // Dedicated Tariff & Carbon Footprint Simulator
    Route::get('/calculator', [CalculatorController::class, 'index'])->name('calculator.index');
    Route::post('/calculator/estimate', [CalculatorController::class, 'estimate'])->name('calculator.estimate');

    // Shipments: Operations for Operator & Admin
    Route::middleware('role:admin,operator')->group(function () {
        Route::get('/shipments/create', [ShipmentController::class, 'create'])->name('shipments.create');
        Route::post('/shipments', [ShipmentController::class, 'store'])->name('shipments.store');
        Route::get('/shipments/{shipment}/edit', [ShipmentController::class, 'edit'])->name('shipments.edit')->whereNumber('shipment');
        Route::put('/shipments/{shipment}', [ShipmentController::class, 'update'])->name('shipments.update')->whereNumber('shipment');
        Route::post('/shipments/{shipment}/transition', [ShipmentController::class, 'transition'])->name('shipments.transition')->whereNumber('shipment');
        Route::post('/shipments/{shipment}/tracking', [TrackingEventController::class, 'store'])->name('shipments.tracking.store')->whereNumber('shipment');
        Route::post('/shipments/{shipment}/simulate-checkpoint', [TrackingEventController::class, 'simulate'])->name('shipments.simulate_checkpoint')->whereNumber('shipment');
        Route::post('/exceptions/{exception}/resolve', [ShipmentExceptionController::class, 'resolve'])->name('exceptions.resolve')->whereNumber('exception');
    });

    // Shipments: Deletion exclusively for Admin
    Route::middleware('role:admin')->group(function () {
        Route::delete('/shipments/{shipment}', [ShipmentController::class, 'destroy'])->name('shipments.destroy')->whereNumber('shipment');
    });

    // Master Data: View-only for Operator & Admin
    Route::middleware('role:admin,operator')->group(function () {
        Route::get('/locations/lookup-coordinates', [LocationController::class, 'lookupCoordinates'])->name('locations.lookup');
        Route::get('/carriers', [CarrierController::class, 'index'])->name('carriers.index');
        Route::get('/carriers/{carrier}', [CarrierController::class, 'show'])->name('carriers.show')->whereNumber('carrier');

        Route::get('/locations', [LocationController::class, 'index'])->name('locations.index');
        Route::get('/locations/{location}', [LocationController::class, 'show'])->name('locations.show')->whereNumber('location');
    });

    // Master Data & Audit Logs: Mutations restricted exclusively to Admin
    Route::middleware('role:admin')->group(function () {
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit_logs.index');
        Route::resource('carriers', CarrierController::class)->except(['index', 'show']);
        Route::resource('locations', LocationController::class)->except(['index', 'show']);
        Route::resource('users', UserController::class);
    });
});

Route::fallback(fn () => abort(404))
    ->where('fallbackPlaceholder', '(?!api(?:/|$)).*');
