<?php

use App\Http\Controllers\Api\V1\AdminUserController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\EventController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\MeEventController;
use App\Http\Controllers\Api\V1\MeStatsController;
use App\Http\Controllers\Api\V1\RegistrationController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\PasswordController;
use Laravel\Fortify\Http\Controllers\ProfileInformationController;

/*
|--------------------------------------------------------------------------
| Public events (ROADMAP §7.3)
|--------------------------------------------------------------------------
*/
Route::get('/events', [EventController::class, 'index']);
Route::get('/events/{event:slug}', [EventController::class, 'show']);
Route::get('/categories', [CategoryController::class, 'index']);

/*
|--------------------------------------------------------------------------
| Authenticated profile routes (ROADMAP §7.3)
|--------------------------------------------------------------------------
|
| Fortify exposes /user/profile-information and /user/password. The SPA
| contract uses /me and /me/password, so both paths are wired to the same
| Fortify actions.
|
*/
Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/me', MeController::class);
    Route::patch('/me', [ProfileInformationController::class, 'update']);
    Route::put('/me/password', [PasswordController::class, 'update']);

    Route::get('/me/stats', MeStatsController::class);
    Route::get('/me/events', [MeEventController::class, 'index']);
    Route::get('/me/events/{event}', [MeEventController::class, 'show']);
});

Route::middleware(['auth:sanctum', 'verified'])->group(function (): void {
    Route::post('/events', [EventController::class, 'store']);
    Route::patch('/events/{event}', [EventController::class, 'update']);
    Route::delete('/events/{event}', [EventController::class, 'destroy']);
    Route::post('/events/{event}/publish', [EventController::class, 'publish']);
    Route::post('/events/{event}/cancel', [EventController::class, 'cancel']);

    Route::post('/events/{event}/registrations', [RegistrationController::class, 'store']);
    Route::get('/events/{event}/registrations', [RegistrationController::class, 'index']);
    Route::get('/events/{event}/registrations/export', [RegistrationController::class, 'export']);
    Route::get('/me/registrations', [RegistrationController::class, 'mine']);
    Route::delete('/registrations/{registration}', [RegistrationController::class, 'destroy']);
});

/*
|--------------------------------------------------------------------------
| Administration (ROADMAP §7.3)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'role:admin', 'two-factor'])
    ->prefix('admin')
    ->group(function (): void {
        Route::get('/users', [AdminUserController::class, 'index']);
        Route::patch('/users/{user}/role', [AdminUserController::class, 'updateRole']);
    });
