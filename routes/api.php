<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CreatorStudioController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes (Tanpa Token)
|--------------------------------------------------------------------------
*/
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

Route::prefix('media')->group(function () {
    Route::get('/', [MediaController::class, 'index']);
    Route::get('/{media}', [MediaController::class, 'show']);
});

/*
|--------------------------------------------------------------------------
| Protected Routes (Wajib JWT Token Valid)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth.jwt'])->group(function () {
    // Authentication (Protected)
    Route::prefix('auth')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });

    // User & Personal Media Collection (Modul 4, protected with JWT)
    Route::apiResource('users', UserController::class)->only(['index', 'show', 'store']);
    Route::prefix('users/{user}')->group(function () {
        Route::get('/collection', [UserController::class, 'collection']);
        Route::post('/collection', [UserController::class, 'addToCollection']);
        Route::delete('/collection/{media}', [UserController::class, 'removeFromCollection']);
    });

    // Creator-Only Routes (RBAC: role=creator)
    Route::middleware(['role:creator'])->group(function () {
        // Creator Studio CRUD + File Upload
        Route::prefix('creator')->group(function () {
            Route::apiResource('media', CreatorStudioController::class)
                ->parameters(['media' => 'media'])
                ->names('creator.media');
        });

        // Modul 4 Media Write CRUD Compatibility
        Route::post('/media', [MediaController::class, 'store']);
        Route::match(['put', 'patch'], '/media/{media}', [MediaController::class, 'update']);
        Route::delete('/media/{media}', [MediaController::class, 'destroy']);
    });
});
