<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoriaController;
use App\Http\Controllers\Api\DevolucaoController;
use App\Http\Controllers\Api\EmprestimoController;
use App\Http\Controllers\Api\EquipamentoController;
use App\Http\Controllers\Api\ManutencaoController;
use App\Http\Controllers\Api\ReservaController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

// Every route here is prefixed with /api and throttled to 60 req/min per IP (RNF07).

// Login: devolve um token (limite extra de tentativas contra força bruta)
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

// Todas as rotas abaixo precisam de token (RNF04)
Route::middleware('auth:sanctum')->group(function () {
    // Utilizador autenticado
    Route::get('/me', [AuthController::class, 'me']);

    // Logout: apaga o token usado no pedido
    Route::post('/logout', [AuthController::class, 'logout']);

    // Listar categorias (qualquer utilizador autenticado)
    Route::get('/categorias', [CategoriaController::class, 'index']);

    // Mostrar uma categoria
    Route::get('/categorias/{categoria}', [CategoriaController::class, 'show']);

    // Listar equipamentos (qualquer utilizador autenticado)
    Route::get('/equipamentos', [EquipamentoController::class, 'index']);

    // Mostrar um equipamento
    Route::get('/equipamentos/{equipamento}', [EquipamentoController::class, 'show']);

    // Listar reservas (o utilizador vê as suas, o gestor e o administrador veem todas)
    Route::get('/reservas', [ReservaController::class, 'index']);

    // Mostrar uma reserva
    Route::get('/reservas/{reserva}', [ReservaController::class, 'show']);

    // Criar uma reserva (qualquer utilizador, em nome próprio)
    Route::post('/reservas', [ReservaController::class, 'store']);

    // Cancelar uma reserva (a reserva fica na base de dados com o estado cancelada)
    Route::delete('/reservas/{reserva}', [ReservaController::class, 'destroy']);

    // Só para o gestor e o administrador: aprovar e recusar reservas (RF08), registar levantamentos (RF09), devoluções (RF10) e manutenções (RF11)
    Route::middleware('role:gestor,administrador')->group(function () {
        Route::post('/reservas/{reserva}/aprovar', [ReservaController::class, 'approve']);
        Route::post('/reservas/{reserva}/recusar', [ReservaController::class, 'refuse']);

        // Listar empréstimos (RF12)
        Route::get('/emprestimos', [EmprestimoController::class, 'index']);

        // Mostrar um empréstimo
        Route::get('/emprestimos/{emprestimo}', [EmprestimoController::class, 'show']);

        // Registar o levantamento de uma reserva aprovada (RF09)
        Route::post('/emprestimos', [EmprestimoController::class, 'store']);

        // Listar devoluções
        Route::get('/devolucoes', [DevolucaoController::class, 'index']);

        // Mostrar uma devolução
        Route::get('/devolucoes/{devolucao}', [DevolucaoController::class, 'show']);

        // Registar a devolução de um empréstimo (RF10)
        Route::post('/devolucoes', [DevolucaoController::class, 'store']);

        // Listar manutenções
        Route::get('/manutencoes', [ManutencaoController::class, 'index']);

        // Mostrar uma manutenção
        Route::get('/manutencoes/{manutencao}', [ManutencaoController::class, 'show']);

        // Agendar uma manutenção (RF11)
        Route::post('/manutencoes', [ManutencaoController::class, 'store']);

        // Terminar uma manutenção (RF11)
        Route::post('/manutencoes/{manutencao}/terminar', [ManutencaoController::class, 'finish']);

        // Corrigir o motivo ou o fim de uma manutenção (só PATCH: o resto não se altera)
        Route::patch('/manutencoes/{manutencao}', [ManutencaoController::class, 'update']);

        // Apagar uma manutenção que ainda não começou
        Route::delete('/manutencoes/{manutencao}', [ManutencaoController::class, 'destroy']);
    });

    // Only the administrador writes (RF13).
    Route::middleware('role:administrador')->group(function () {
        // Criar uma categoria
        Route::post('/categorias', [CategoriaController::class, 'store']);

        // Atualizar uma categoria (PATCH pode enviar só os campos a mudar)
        Route::put('/categorias/{categoria}', [CategoriaController::class, 'update']);
        Route::patch('/categorias/{categoria}', [CategoriaController::class, 'update']);

        // Apagar uma categoria
        Route::delete('/categorias/{categoria}', [CategoriaController::class, 'destroy']);

        // Criar um equipamento
        Route::post('/equipamentos', [EquipamentoController::class, 'store']);

        // Atualizar um equipamento (PATCH pode enviar só os campos a mudar)
        Route::put('/equipamentos/{equipamento}', [EquipamentoController::class, 'update']);
        Route::patch('/equipamentos/{equipamento}', [EquipamentoController::class, 'update']);

        // Apagar um equipamento
        Route::delete('/equipamentos/{equipamento}', [EquipamentoController::class, 'destroy']);

        // Listar utilizadores (RF15)
        Route::get('/users', [UserController::class, 'index']);

        // Mostrar um utilizador
        Route::get('/users/{user}', [UserController::class, 'show']);

        // Criar um utilizador
        Route::post('/users', [UserController::class, 'store']);

        // Atualizar um utilizador (PATCH pode enviar só os campos a mudar)
        Route::put('/users/{user}', [UserController::class, 'update']);
        Route::patch('/users/{user}', [UserController::class, 'update']);

        // Apagar um utilizador
        Route::delete('/users/{user}', [UserController::class, 'destroy']);
    });
});
