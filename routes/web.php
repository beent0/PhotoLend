<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Web\Admin\CategoriaController;
use App\Http\Controllers\Web\Admin\EquipamentoController;
use App\Http\Controllers\Web\Admin\UtilizadorController;
use App\Http\Controllers\Web\CatalogoController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\Gestao\EmprestimoController;
use App\Http\Controllers\Web\Gestao\ManutencaoController;
use App\Http\Controllers\Web\Gestao\PainelController;
use App\Http\Controllers\Web\Gestao\ReservaController as GestaoReservaController;
use App\Http\Controllers\Web\HistoricoController;
use App\Http\Controllers\Web\HomeController;
use App\Http\Controllers\Web\ReservaController;
use Illuminate\Support\Facades\Route;

// Public home page (#26).
Route::get('/', HomeController::class)->name('home');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->middleware('verified')->name('dashboard'); // #32

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Every authenticated user (RF02–RF07). Route names are used by App\View\Navigation (#25).
    Route::get('/catalogo', [CatalogoController::class, 'index'])->name('catalogo.index'); // #27, #28
    Route::get('/catalogo/{equipamento}', [CatalogoController::class, 'show'])->name('catalogo.show'); // #28

    // Only the utilizador reserves and borrows equipment. Gestor and administrador approve or
    // refuse reservations and register pickups and returns in Gestão (RF08–RF10).
    Route::middleware('can:reservar')->group(function () {
        Route::get('/reservas', [ReservaController::class, 'index'])->name('reservas.index'); // #30
        Route::get('/reservas/criar', [ReservaController::class, 'create'])->name('reservas.create'); // #29
        Route::post('/reservas', [ReservaController::class, 'store'])->name('reservas.store'); // #29
        Route::delete('/reservas/{reserva}', [ReservaController::class, 'destroy'])->name('reservas.destroy'); // #30: cancel

        Route::get('/historico', [HistoricoController::class, 'index'])->name('historico.index'); // #31, RF06
    });

    // Gestor and administrador (RF08–RF12). The administrador can do everything the gestor does.
    Route::middleware('can:gerir')->prefix('gestao')->name('gestao.')->group(function () {
        Route::get('/painel', PainelController::class)->name('painel'); // #36

        Route::get('/reservas', [GestaoReservaController::class, 'index'])->name('reservas.index'); // #33
        Route::post('/reservas/{reserva}/aprovar', [GestaoReservaController::class, 'approve'])->name('reservas.approve');
        Route::post('/reservas/{reserva}/recusar', [GestaoReservaController::class, 'refuse'])->name('reservas.refuse');

        Route::get('/emprestimos', [EmprestimoController::class, 'index'])->name('emprestimos.index'); // #34
        Route::post('/emprestimos', [EmprestimoController::class, 'store'])->name('emprestimos.store'); // pickup
        Route::post('/emprestimos/{emprestimo}/devolucao', [EmprestimoController::class, 'devolver'])->name('emprestimos.devolver'); // return

        Route::post('/manutencoes/{manutencao}/terminar', [ManutencaoController::class, 'finish'])->name('manutencoes.finish'); // #35
        Route::resource('manutencoes', ManutencaoController::class)
            ->except('show')
            ->parameters(['manutencoes' => 'manutencao']);
    });

    // Administrador only (RF13–RF15).
    Route::middleware('can:administrar')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('categorias', CategoriaController::class)->except('show'); // #37
        // The list of equipment is the catalogue: the administrador edits and deletes from there (#38)
        Route::resource('equipamentos', EquipamentoController::class)->except('index', 'show');
        Route::get('/equipamentos', fn () => redirect()->route('catalogo.index')); // old address of the list (GET only: POST creates)

        Route::get('/utilizadores', [UtilizadorController::class, 'index'])->name('utilizadores.index'); // #39
        Route::patch('/utilizadores/{user}', [UtilizadorController::class, 'update'])->name('utilizadores.update');
    });
});

require __DIR__.'/auth.php';
