<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreManutencaoRequest;
use App\Http\Requests\UpdateManutencaoRequest;
use App\Http\Resources\ManutencaoResource;
use App\Models\Equipamento;
use App\Models\Manutencao;
use Illuminate\Http\Request;

// RF11: só o gestor e o administrador (ver routes/api.php). Só se corrige o motivo e o fim, e só se apaga uma que ainda não começou.
class ManutencaoController extends Controller
{
    // GET /api/manutencoes?equipment_id=...&per_page=...
    public function index(Request $request)
    {
        $request->validate([
            'equipment_id' => ['nullable', 'integer'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Manutencao::with('equipamento')->orderBy('start_date', 'desc');

        // Filtro opcional pelo equipamento
        if ($request->filled('equipment_id')) {
            $query->where('equipment_id', $request->equipment_id);
        }

        $manutencoes = $query->paginate($request->input('per_page', 15))->withQueryString();

        return ManutencaoResource::collection($manutencoes);
    }

    // GET /api/manutencoes/{manutencao}
    public function show(Manutencao $manutencao)
    {
        $manutencao->load('equipamento');

        return new ManutencaoResource($manutencao);
    }

    // POST /api/manutencoes: agenda uma manutenção (sem end_date fica em aberto)
    public function store(StoreManutencaoRequest $request)
    {
        $equipamento = Equipamento::find($request->equipment_id);

        // As regras estão no modelo e dão 422 se falharem
        $manutencao = $equipamento->startMaintenance($request->motive, $request->start_date, $request->end_date);
        $manutencao->load('equipamento');

        return (new ManutencaoResource($manutencao))->response()->setStatusCode(201);
    }

    // POST /api/manutencoes/{manutencao}/terminar: termina a manutenção agora
    public function finish(Manutencao $manutencao)
    {
        // As regras estão no modelo e dão 422 se falharem
        $manutencao->finish();
        $manutencao->load('equipamento');

        return new ManutencaoResource($manutencao);
    }

    // PATCH /api/manutencoes/{manutencao}: só motive e end_date
    public function update(UpdateManutencaoRequest $request, Manutencao $manutencao)
    {
        // As regras estão no modelo e dão 422 se falharem
        $manutencao->updateDetails($request->validated());
        $manutencao->load('equipamento');

        return new ManutencaoResource($manutencao);
    }

    // DELETE /api/manutencoes/{manutencao}
    public function destroy(Manutencao $manutencao)
    {
        // A regra está no modelo; aqui só se traduz para 409
        if (! $manutencao->canBeDeleted()) {
            return response()->json([
                'message' => 'Só é possível apagar uma manutenção que ainda não começou.',
            ], 409);
        }

        $manutencao->delete();

        return response()->noContent();
    }
}
