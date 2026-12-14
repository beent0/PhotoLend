<?php

namespace App\Http\Controllers\Web;

use App\Http\Requests\StoreReservaRequest;
use App\Models\Equipamento;
use App\Models\Reserva;
use App\Models\User;
use App\View\Estado;
use App\View\SelecaoReserva;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// RF04, RF05: the logged-in user's own reservations (#29, #30).
class ReservaController extends WebController
{
    public function index(Request $request): View
    {
        $filtros = $request->validate([
            'estado' => ['nullable', Rule::in(array_keys(Estado::opcoes('reserva')))],
        ]);

        $query = $request->user()->reservas()
            ->with('equipamentos.categoria', 'emprestimo.devolucao')
            ->orderByDesc('start_date');

        if (filled($filtros['estado'] ?? null)) {
            $query->where('state', $filtros['estado']);
        }

        return view('reservas.index', [
            'reservas' => $query->paginate(10)->withQueryString(),
        ]);
    }

    public function create(Request $request): View
    {
        // Equipamento escolhido no catálogo (botão "Reservar"); depois de um erro, o que estava no formulário
        $selecao = SelecaoReserva::doPedido($request);
        $ids = array_map('intval', (array) $request->old('equipamentos', $selecao->equipamentos));

        $escolhidos = Equipamento::with('categoria', 'imagens')
            ->whereIn('equipment_id', $ids)
            ->where('state', '!=', 'inativo')
            ->orderBy('brand')->orderBy('model')
            ->get();

        return view('reservas.create', [
            'escolhidos' => $escolhidos,
            'selecao' => new SelecaoReserva($escolhidos->modelKeys()),
            'inicio' => $this->paraInput($request->old('start_date', $request->query('inicio'))),
            'fim' => $this->paraInput($request->old('end_date', $request->query('fim'))),
        ]);
    }

    public function store(StoreReservaRequest $request): RedirectResponse
    {
        // As regras (datas, equipamento existe e está livre no período) estão em Reserva::book() (RN01–RN03)
        Reserva::book(
            $request->user(),
            array_map('intval', $request->validated('equipamentos')),
            $request->validated('start_date'),
            $request->validated('end_date'),
            $request->validated('observations'),
        );

        return redirect()->route('reservas.index')
            ->with('success', 'Reserva criada. Fica pendente até um gestor a aprovar.');
    }

    public function destroy(Reserva $reserva): RedirectResponse
    {
        // Só o dono cancela nesta página
        Gate::allowIf(fn (User $user) => (int) $reserva->user_id === (int) $user->user_id);

        return $this->executar(fn () => $reserva->cancel(), 'Reserva cancelada.');
    }

    /**
     * A date from the query string in the format of <input type="datetime-local">, or null.
     */
    private function paraInput(mixed $valor): ?string
    {
        if (! is_string($valor) || $valor === '') {
            return null;
        }

        try {
            return Carbon::parse($valor)->format('Y-m-d\TH:i');
        } catch (\Throwable) {
            return null;
        }
    }
}
