<?php

namespace App\Http\Controllers\Web;

use App\Enums\Role;
use App\Models\Devolucao;
use App\Models\Emprestimo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// RF07: the user's dashboard with active reservations, upcoming returns and history (#32).
class DashboardController extends WebController
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        // Gestor and administrador do not reserve: their Painel is the management one (#36)
        if (! $user->hasRole(Role::Utilizador)) {
            return redirect()->route('gestao.painel');
        }
        $doUtilizador = fn (Builder $q) => $q->where('user_id', $user->user_id);

        // Reservas por acontecer ou a decorrer (Reserva::scopeActive)
        $reservasAtivas = $user->reservas()->active()
            ->with('equipamentos', 'emprestimo')
            ->orderBy('start_date')
            ->get();

        // Empréstimos por devolver, o mais urgente primeiro; os em atraso ficam destacados (RN07)
        $porDevolver = Emprestimo::ongoing()
            ->whereHas('reserva', $doUtilizador)
            ->with('reserva.equipamentos')
            ->get()
            ->sortBy(fn (Emprestimo $e) => $e->reserva->end_date)
            ->values();

        $ultimasDevolucoes = Devolucao::query()
            ->whereHas('emprestimo.reserva', $doUtilizador)
            ->with('emprestimo.reserva.equipamentos')
            ->latest('returned_at')
            ->limit(5)
            ->get();

        return view('dashboard', [
            'reservasAtivas' => $reservasAtivas,
            'porDevolver' => $porDevolver,
            'emAtraso' => $porDevolver->filter(fn (Emprestimo $e) => $e->reserva->end_date->lt(now()))->count(),
            'pendentes' => $reservasAtivas->where('state', 'pendente')->count(),
            'ultimasDevolucoes' => $ultimasDevolucoes,
        ]);
    }
}
