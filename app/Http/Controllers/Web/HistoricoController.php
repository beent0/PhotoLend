<?php

namespace App\Http\Controllers\Web;

use App\Models\Emprestimo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

// RF06: the logged-in user's loans and returns (#31).
class HistoricoController extends WebController
{
    public function index(Request $request): View
    {
        $emprestimos = Emprestimo::query()
            ->whereHas('reserva', fn (Builder $q) => $q->where('user_id', $request->user()->user_id))
            ->with('reserva.equipamentos', 'devolucao')
            ->orderByDesc('picked_up_at')
            ->paginate(10);

        return view('historico.index', ['emprestimos' => $emprestimos]);
    }
}
