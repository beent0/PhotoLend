<?php

namespace App\Http\Controllers\Web\Gestao;

use App\Http\Controllers\Web\WebController;
use App\Models\Devolucao;
use App\Models\Emprestimo;
use App\Models\Reserva;
use App\Rules\ValidUtf8;
use App\View\Estado;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// RF09, RF10: register pickups and returns (#34).
class EmprestimoController extends WebController
{
    public function index(): View
    {
        // Aprovadas e ainda não levantadas (RN04)
        $porLevantar = Reserva::where('state', 'aprovada')
            ->doesntHave('emprestimo')
            ->with('user', 'equipamentos')
            ->orderBy('start_date')
            ->get();

        // Levantadas e por devolver; a mais urgente primeiro (RN07)
        $emCurso = Emprestimo::ongoing()
            ->with('reserva.user', 'reserva.equipamentos', 'manager')
            ->get()
            ->sortBy(fn (Emprestimo $e) => $e->reserva->end_date)
            ->values();

        $devolucoes = Devolucao::with('emprestimo.reserva.user', 'emprestimo.reserva.equipamentos')
            ->latest('returned_at')
            ->limit(10)
            ->get();

        return view('gestao.emprestimos.index', [
            'porLevantar' => $porLevantar,
            'emCurso' => $emCurso,
            'devolucoes' => $devolucoes,
            'estadosFinais' => Estado::opcoes('devolucao'),
        ]);
    }

    // Levantamento (RF09): cria o empréstimo e marca o equipamento como emprestado (Reserva::pickUp, RN04)
    public function store(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'reservation_id' => ['required', 'integer', Rule::exists('reservas', 'reservation_id')],
        ]);

        $reserva = Reserva::findOrFail($dados['reservation_id']);

        return $this->executar(
            fn () => $reserva->pickUp($request->user()),
            "Levantamento da reserva #{$reserva->reservation_id} registado.",
        );
    }

    // Devolução (RF10): estado final e observações (Emprestimo::registerReturn, RN05, RN06)
    public function devolver(Request $request, Emprestimo $emprestimo): RedirectResponse
    {
        // Cada empréstimo tem o seu formulário na página: os erros vão para um saco próprio
        $dados = $request->validateWithBag('devolucao'.$emprestimo->loan_id, [
            'final_state' => ['required', Rule::in(array_keys(Estado::opcoes('devolucao')))],
            'observations' => ['nullable', 'string', new ValidUtf8, 'max:1000'],
        ]);

        $mensagem = $dados['final_state'] === 'danificado'
            ? 'Devolução registada. O equipamento foi para manutenção.'
            : 'Devolução registada. O equipamento está disponível.';

        return $this->executar(
            fn () => $emprestimo->registerReturn($dados['final_state'], $dados['observations'] ?? null),
            $mensagem,
        );
    }
}
