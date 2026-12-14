<?php

namespace App\Http\Controllers\Web\Gestao;

use App\Http\Controllers\Web\WebController;
use App\Models\Emprestimo;
use App\Models\Equipamento;
use App\Models\Reserva;
use App\Models\User;
use App\View\Estado;
use Illuminate\View\View;

// RF12: management dashboard (#36). The queries are the ones in the models (note 019).
class PainelController extends WebController
{
    public function __invoke(): View
    {
        // Todos os estados aparecem, mesmo com zero
        $contagem = Equipamento::countByState();
        $porEstado = collect(Estado::opcoes('equipamento'))
            ->map(fn ($label, $estado) => $contagem->get($estado, 0));

        $emCurso = Emprestimo::ongoing()->with('reserva.user', 'reserva.equipamentos')->get();

        $emAtraso = Emprestimo::overdue()
            ->with('reserva.user', 'reserva.equipamentos')
            ->get()
            ->sortBy(fn (Emprestimo $e) => $e->reserva->end_date)
            ->values();

        $porUtilizador = User::withCount('reservas')
            ->withCount(['reservas as reservas_ativas_count' => fn ($q) => $q->active()])
            ->whereHas('reservas')
            ->orderByDesc('reservas_count')
            ->orderBy('username')
            ->limit(10)
            ->get();

        return view('gestao.painel', [
            'porEstado' => $porEstado,
            'totalEquipamentos' => $porEstado->sum(),
            'emCurso' => $emCurso,
            'emAtraso' => $emAtraso,
            'pendentes' => Reserva::where('state', 'pendente')->count(),
            'porLevantar' => Reserva::where('state', 'aprovada')->doesntHave('emprestimo')->count(),
            'porUtilizador' => $porUtilizador,
        ]);
    }
}
