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

    // Listar categorias (qualquer utilizador autenticado)
    Route::get('/categorias', [CategoriaController::class, 'index']);

    // Mostrar uma categoria
    Route::get('/categorias/{categoria}', [CategoriaController::class, 'show']);

    // Only the administrador writes (RF13).
    Route::middleware('role:administrador')->group(function () {
        // Criar uma categoria
        Route::post('/categorias', [CategoriaController::class, 'store']);

        // Atualizar uma categoria (PATCH pode enviar só os campos a mudar)
        Route::put('/categorias/{categoria}', [CategoriaController::class, 'update']);
        Route::patch('/categorias/{categoria}', [CategoriaController::class, 'update']);

        // Apagar uma categoria
        Route::delete('/categorias/{categoria}', [CategoriaController::class, 'destroy']);

        // User management (RF15).
        Route::apiResource('users', UserController::class);
    });
});
