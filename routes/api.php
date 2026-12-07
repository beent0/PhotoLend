<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoriaController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

// Every route here is prefixed with /api and throttled to 60 req/min per IP (RNF07).

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

// Route names get an "api." prefix so they never clash with the web routes.
Route::middleware('auth:sanctum')->name('api.')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Any authenticated user can read.
    Route::apiResource('categorias', CategoriaController::class)->only(['index', 'show']);

    // Only the administrador writes (RF13).
    Route::middleware('role:administrador')->group(function () {
        Route::apiResource('categorias', CategoriaController::class)->except(['index', 'show']);

        // User management (RF15).
        Route::apiResource('users', UserController::class);
    });
});
