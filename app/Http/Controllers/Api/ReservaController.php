<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReservaRequest;
use App\Http\Resources\ReservaResource;
use App\Models\Reserva;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// RF04, RF05, RF08: o utilizador gere as suas reservas, o gestor e o administrador veem todas.
class ReservaController extends Controller
{
    // GET /api/reservas?state=...&per_page=...
    public function index(Request $request)
    {
        $request->validate([
            'state' => ['nullable', Rule::in(['pendente', 'aprovada', 'recusada', 'cancelada'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Reserva::with('user', 'equipamentos')->orderBy('start_date', 'desc');

        // O utilizador só vê as suas reservas
        $user = auth()->user();
        if (! $user->isGestor() && ! $user->isAdmin()) {
            $query->where('user_id', $user->user_id);
        }

        // Filtro opcional por estado
        if ($request->filled('state')) {
            $query->where('state', $request->state);
        }

        $reservas = $query->paginate($request->input('per_page', 15))->withQueryString();

        return ReservaResource::collection($reservas);
    }

    // GET /api/reservas/{reserva}
    public function show(Reserva $reserva)
    {
        // Só o dono, o gestor ou o administrador
        $user = auth()->user();
        if ($reserva->user_id != $user->user_id && ! $user->isGestor() && ! $user->isAdmin()) {
            abort(403);
        }

        $reserva->load('user', 'equipamentos');

        return new ReservaResource($reserva);
    }

    // POST /api/reservas
    public function store(StoreReservaRequest $request)
    {
        // As regras (datas, disponibilidade) estão no modelo e dão 422 se falharem
        $reserva = Reserva::book(
            auth()->user(),
            $request->equipamentos,
            $request->start_date,
            $request->end_date,
            $request->observations
        );
        $reserva->load('user', 'equipamentos');

        return (new ReservaResource($reserva))->response()->setStatusCode(201);
    }

    // POST /api/reservas/{reserva}/aprovar (gestor e administrador)
    public function approve(Reserva $reserva)
    {
        $reserva->approve();
        $reserva->load('user', 'equipamentos');

        return new ReservaResource($reserva);
    }

    // POST /api/reservas/{reserva}/recusar (gestor e administrador)
    public function refuse(Reserva $reserva)
    {
        $reserva->refuse();
        $reserva->load('user', 'equipamentos');

        return new ReservaResource($reserva);
    }

    // DELETE /api/reservas/{reserva}: cancela, a reserva fica na base de dados
    public function destroy(Reserva $reserva)
    {
        // Só o dono, o gestor ou o administrador
        $user = auth()->user();
        if ($reserva->user_id != $user->user_id && ! $user->isGestor() && ! $user->isAdmin()) {
            abort(403);
        }

        $reserva->cancel();
        $reserva->load('user', 'equipamentos');

        return new ReservaResource($reserva);
    }
}
