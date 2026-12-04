<?php

use App\Http\Controllers\Api\V1\AdminUserController;
use App\Http\Controllers\Api\V1\MeController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\PasswordController;
use Laravel\Fortify\Http\Controllers\ProfileInformationController;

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
