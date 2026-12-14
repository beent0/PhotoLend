<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEquipamentoRequest;
use App\Http\Requests\UpdateEquipamentoRequest;
use App\Http\Resources\EquipamentoResource;
use App\Models\Equipamento;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

// RF02, RF03, RF14: qualquer utilizador lê, só o administrador escreve (ver routes/api.php).
class EquipamentoController extends Controller
{
    // GET /api/equipamentos?search=...&category_id=...&state=...&inicio=...&fim=...&per_page=...
    public function index(Request $request)
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer'],
            'state' => ['nullable', Rule::in(['disponivel', 'emprestado', 'manutencao', 'inativo'])],
            // O período tem de vir completo (RF03)
            'inicio' => ['nullable', 'date', 'required_with:fim'],
            'fim' => ['nullable', 'date', 'required_with:inicio', 'after:inicio'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Equipamento::with('categoria')->orderBy('brand')->orderBy('model');

        // O utilizador não vê equipamentos inativos
        $user = auth()->user();
        if (! $user->isGestor() && ! $user->isAdmin()) {
            $query->where('state', '!=', 'inativo');
        }

        // Pesquisa opcional na marca, modelo ou número de série
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('brand', 'like', '%'.$search.'%')
                    ->orWhere('model', 'like', '%'.$search.'%')
                    ->orWhere('serial_number', 'like', '%'.$search.'%');
            });
        }

        // Filtros opcionais
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }
        if ($request->filled('state')) {
            $query->where('state', $request->state);
        }

        // Só os disponíveis no período: a regra está no modelo (isAvailable)
        if ($request->filled('inicio')) {
            $disponiveis = [];
            foreach ($query->get() as $equipamento) {
                if ($equipamento->isAvailable($request->inicio, $request->fim)) {
                    $disponiveis[] = $equipamento->equipment_id;
                }
            }

            $query->whereIn('equipment_id', $disponiveis);
        }

        $equipamentos = $query->paginate($request->input('per_page', 15))->withQueryString();

        return EquipamentoResource::collection($equipamentos);
    }

    // GET /api/equipamentos/{equipamento}
    public function show(Equipamento $equipamento)
    {
        // Para o utilizador, um equipamento inativo é como se não existisse
        $user = auth()->user();
        if ($equipamento->state === 'inativo' && ! $user->isGestor() && ! $user->isAdmin()) {
            abort(404);
        }

        $equipamento->load('categoria');

        return new EquipamentoResource($equipamento);
    }

    // POST /api/equipamentos
    public function store(StoreEquipamentoRequest $request)
    {
        $equipamento = Equipamento::create($request->validated());

        // Recarregar para trazer o estado por omissão (disponivel) definido na base de dados
        $equipamento->refresh();
        $equipamento->load('categoria');

        return (new EquipamentoResource($equipamento))->response()->setStatusCode(201);
    }

    // PUT/PATCH /api/equipamentos/{equipamento}
    public function update(UpdateEquipamentoRequest $request, Equipamento $equipamento)
    {
        // O estado não muda enquanto o equipamento está emprestado ou em manutenção
        if ($request->has('state') && in_array($equipamento->state, ['emprestado', 'manutencao'])) {
            throw ValidationException::withMessages([
                'state' => 'Não é possível alterar o estado de um equipamento emprestado ou em manutenção.',
            ]);
        }

        $equipamento->update($request->validated());
        $equipamento->load('categoria');

        return new EquipamentoResource($equipamento);
    }

    // DELETE /api/equipamentos/{equipamento}
    public function destroy(Equipamento $equipamento)
    {
        // A regra está no modelo; aqui só se traduz para 409
        if (! $equipamento->canBeDeleted()) {
            return response()->json([
                'message' => 'Não é possível apagar um equipamento com reservas ou manutenções.',
            ], 409);
        }

        $equipamento->delete();

        return response()->noContent();
    }
}
