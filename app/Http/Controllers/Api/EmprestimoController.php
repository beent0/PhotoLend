<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEmprestimoRequest;
use App\Http\Resources\EmprestimoResource;
use App\Models\Emprestimo;
use App\Models\Reserva;
use Illuminate\Http\Request;

// RF09, RF12: só o gestor e o administrador (ver routes/api.php). Os empréstimos são histórico: sem editar nem apagar.
class EmprestimoController extends Controller
{
    // GET /api/emprestimos?em_curso=1&atrasados=1&per_page=...
    public function index(Request $request)
    {
        $request->validate([
            'em_curso' => ['nullable', 'boolean'],
            'atrasados' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Emprestimo::with('reserva.user', 'reserva.equipamentos', 'manager', 'devolucao')
            ->orderBy('picked_up_at', 'desc');

        // Filtros opcionais: usam os scopes do modelo
        if ($request->boolean('em_curso')) {
            $query->ongoing();
        }
        if ($request->boolean('atrasados')) {
            $query->overdue();
        }

        $emprestimos = $query->paginate($request->input('per_page', 15))->withQueryString();

        return EmprestimoResource::collection($emprestimos);
    }

    // GET /api/emprestimos/{emprestimo}
    public function show(Emprestimo $emprestimo)
    {
        $emprestimo->load('reserva.user', 'reserva.equipamentos', 'manager', 'devolucao');

        return new EmprestimoResource($emprestimo);
    }

    // POST /api/emprestimos: levantamento de uma reserva aprovada
    public function store(StoreEmprestimoRequest $request)
    {
        $reserva = Reserva::find($request->reservation_id);

        // As regras estão no modelo e dão 422 se falharem
        $emprestimo = $reserva->pickUp(auth()->user());
        $emprestimo->load('reserva.user', 'reserva.equipamentos', 'manager', 'devolucao');

        return (new EmprestimoResource($emprestimo))->response()->setStatusCode(201);
    }
}
