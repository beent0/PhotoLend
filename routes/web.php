<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->middleware('verified')->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Pages still to build show "em construção" until their issue replaces the Route::view.
    // Names and role groups are final: App\View\Navigation links to them (#25).

    // Every authenticated user (RF02–RF07).
    Route::view('/catalogo', 'em-construcao', ['title' => 'Catálogo'])->name('catalogo.index'); // #27, #28
    Route::view('/reservas', 'em-construcao', ['title' => 'Minhas reservas'])->name('reservas.index'); // #29, #30
    Route::view('/historico', 'em-construcao', ['title' => 'Histórico'])->name('historico.index'); // #31

    // Gestor and administrador (RF08–RF12). The administrador can do everything the gestor does.
    Route::middleware('role:gestor,administrador')->prefix('gestao')->name('gestao.')->group(function () {
        Route::view('/painel', 'em-construcao', ['title' => 'Painel de gestão'])->name('painel'); // #36
        Route::view('/reservas', 'em-construcao', ['title' => 'Reservas'])->name('reservas.index'); // #33
        Route::view('/emprestimos', 'em-construcao', ['title' => 'Levantamentos e devoluções'])->name('emprestimos.index'); // #34
        Route::view('/manutencoes', 'em-construcao', ['title' => 'Manutenções'])->name('manutencoes.index'); // #35
    });

    // Administrador only (RF13–RF15).
    Route::middleware('role:administrador')->prefix('admin')->name('admin.')->group(function () {
        Route::view('/categorias', 'em-construcao', ['title' => 'Categorias'])->name('categorias.index'); // #37
        Route::view('/equipamentos', 'em-construcao', ['title' => 'Equipamentos'])->name('equipamentos.index'); // #38
        Route::view('/utilizadores', 'em-construcao', ['title' => 'Utilizadores'])->name('utilizadores.index'); // #39
    });
});

require __DIR__.'/auth.php';
