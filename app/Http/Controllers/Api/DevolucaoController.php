<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDevolucaoRequest;
use App\Http\Resources\DevolucaoResource;
use App\Models\Devolucao;
use App\Models\Emprestimo;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// RF10: só o gestor e o administrador (ver routes/api.php). As devoluções são histórico: sem editar nem apagar.
class DevolucaoController extends Controller
{
    // GET /api/devolucoes?final_state=...&per_page=...
    public function index(Request $request)
    {
        $request->validate([
            'final_state' => ['nullable', Rule::in(['bom', 'danificado', 'incompleto'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Devolucao::with('emprestimo.reserva.user', 'emprestimo.reserva.equipamentos')
            ->orderBy('returned_at', 'desc');

        // Filtro opcional pelo estado final
        if ($request->filled('final_state')) {
            $query->where('final_state', $request->final_state);
        }

        $devolucoes = $query->paginate($request->input('per_page', 15))->withQueryString();

        return DevolucaoResource::collection($devolucoes);
    }

    // GET /api/devolucoes/{devolucao}
    public function show(Devolucao $devolucao)
    {
        $devolucao->load('emprestimo.reserva.user', 'emprestimo.reserva.equipamentos');

        return new DevolucaoResource($devolucao);
    }

    // POST /api/devolucoes: devolução de um empréstimo
    public function store(StoreDevolucaoRequest $request)
    {
        $emprestimo = Emprestimo::find($request->loan_id);

        // As regras estão no modelo e dão 422 se falharem
        $devolucao = $emprestimo->registerReturn($request->final_state, $request->observations);
        $devolucao->load('emprestimo.reserva.user', 'emprestimo.reserva.equipamentos');

        return (new DevolucaoResource($devolucao))->response()->setStatusCode(201);
    }
}
