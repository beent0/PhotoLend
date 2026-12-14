<?php

namespace App\Http\Controllers\Web\Gestao;

use App\Http\Controllers\Web\WebController;
use App\Models\Reserva;
use App\View\Estado;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// RF08: every reservation, with approve and refuse (#33).
class ReservaController extends WebController
{
    public function index(Request $request): View|string
    {
        $filtros = $request->validate([
            'estado' => ['nullable', Rule::in([...array_keys(Estado::opcoes('reserva')), 'todas'])],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        // Por omissão mostra o que está à espera de decisão
        $estado = $filtros['estado'] ?? 'pendente';

        $query = Reserva::with('user', 'equipamentos', 'emprestimo.devolucao');

        if ($estado !== 'todas') {
            $query->where('state', $estado);
        }

        if (filled($filtros['search'] ?? null)) {
            $termo = '%'.trim($filtros['search']).'%';
            $query->whereHas('user', fn (Builder $q) => $q->where('username', 'like', $termo)->orWhere('email', 'like', $termo));
        }

        // As pendentes por ordem de chegada ao início; as outras, as mais recentes primeiro
        $estado === 'pendente' ? $query->orderBy('start_date') : $query->orderByDesc('start_date');

        return view('gestao.reservas.index', [
            'reservas' => $query->paginate(15)->withQueryString(),
            'estado' => $estado,
            'contagens' => Reserva::query()->selectRaw('state, count(*) as total')->groupBy('state')->pluck('total', 'state'),
        ])->fragmentIf($request->ajax(), 'resultados'); // live filters (filtrosAoVivo)
    }

    public function approve(Reserva $reserva): RedirectResponse
    {
        // Reserva::approve() volta a verificar a disponibilidade (RN01, RN02)
        return $this->executar(fn () => $reserva->approve(), "Reserva #{$reserva->reservation_id} aprovada.");
    }

    public function refuse(Reserva $reserva): RedirectResponse
    {
        return $this->executar(fn () => $reserva->refuse(), "Reserva #{$reserva->reservation_id} recusada.");
    }
}
