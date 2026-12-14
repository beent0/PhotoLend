<?php

namespace App\Http\Controllers\Web;

use App\Enums\Role;
use App\Models\Categoria;
use App\Models\Equipamento;
use App\View\Estado;
use App\View\SelecaoReserva;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// RF02, RF03: catalogue with search and availability for a period (#27, #28).
class CatalogoController extends WebController
{
    public function index(Request $request): View|string
    {
        $user = $request->user();
        $veInativos = $user->isGestor() || $user->isAdmin();

        $filtros = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'categoria' => ['nullable', 'integer'],
            'estado' => ['nullable', Rule::in(array_keys(Estado::opcoes('equipamento')))],
            // O período tem de vir completo (RF03)
            'inicio' => ['nullable', 'date', 'required_with:fim'],
            'fim' => ['nullable', 'date', 'required_with:inicio', 'after:inicio'],
        ]);

        $query = Equipamento::with('categoria', 'imagens')->orderBy('brand')->orderBy('model');

        // O utilizador não vê equipamentos inativos (como na API)
        if (! $veInativos) {
            $query->where('state', '!=', 'inativo');
        }

        // Pesquisa por nome (marca + modelo), marca, número de série ou categoria
        if (filled($filtros['search'] ?? null)) {
            $termo = '%'.trim($filtros['search']).'%';
            $query->where(function (Builder $q) use ($termo) {
                $q->where('brand', 'like', $termo)
                    ->orWhere('model', 'like', $termo)
                    ->orWhere('serial_number', 'like', $termo)
                    ->orWhereHas('categoria', fn (Builder $c) => $c->where('category_name', 'like', $termo));
            });
        }

        if (filled($filtros['categoria'] ?? null)) {
            $query->where('category_id', $filtros['categoria']);
        }

        if (filled($filtros['estado'] ?? null)) {
            $query->where('state', $filtros['estado']);
        }

        // Só os disponíveis no período: a regra está no modelo (Equipamento::isAvailable, RN01 + RN02)
        $periodo = null;
        if (filled($filtros['inicio'] ?? null)) {
            $periodo = [Carbon::parse($filtros['inicio']), Carbon::parse($filtros['fim'])];
            $disponiveis = $query->clone()->get()
                ->filter(fn (Equipamento $e) => $e->isAvailable(...$periodo))
                ->modelKeys();
            $query->whereIn('equipment_id', $disponiveis);
        }

        // Live search (resources/js/filtros-ao-vivo.js): only the results are sent back
        return view('catalogo.index', [
            'equipamentos' => $query->paginate(12)->withQueryString(),
            'categorias' => Categoria::orderBy('category_name')->get(),
            'estados' => $veInativos ? Estado::opcoes('equipamento') : array_diff_key(Estado::opcoes('equipamento'), ['inativo' => true]),
            'periodo' => $periodo,
            // Equipamento já escolhido para uma nova reserva ("Adicionar equipamento")
            'selecao' => SelecaoReserva::doPedido($request),
            'podeReservar' => $request->user()->hasRole(Role::Utilizador),
            // The administrador edits and deletes equipment from the catalogue (RF14, #38)
            'podeGerir' => $request->user()->isAdmin(),
        ])->fragmentIf($request->ajax(), 'resultados');
    }

    public function show(Request $request, Equipamento $equipamento): View
    {
        $user = $request->user();

        // Para o utilizador, um equipamento inativo é como se não existisse (como na API)
        abort_if($equipamento->state === 'inativo' && ! $user->isGestor() && ! $user->isAdmin(), 404);
        $equipamento->load('imagens');

        $filtros = $request->validate([
            'inicio' => ['nullable', 'date', 'required_with:fim'],
            'fim' => ['nullable', 'date', 'required_with:inicio', 'after:inicio'],
        ]);

        // Verificação de disponibilidade para um período (RF03), com o motivo quando não está livre
        $verificacao = null;
        if (filled($filtros['inicio'] ?? null)) {
            $inicio = Carbon::parse($filtros['inicio']);
            $fim = Carbon::parse($filtros['fim']);
            $motivos = [];

            if ($equipamento->state === 'inativo') {
                $motivos[] = 'O equipamento está inativo.';
            }
            if ($equipamento->hasApprovedReservationBetween($inicio, $fim)) {
                $motivos[] = 'Já tem uma reserva aprovada (ou um empréstimo por devolver) nesse período.';
            }
            if ($equipamento->hasMaintenanceBetween($inicio, $fim)) {
                $motivos[] = 'Tem uma manutenção marcada nesse período.';
            }

            $verificacao = [
                'inicio' => $inicio,
                'fim' => $fim,
                'disponivel' => $equipamento->isAvailable($inicio, $fim),
                'motivos' => $motivos,
            ];
        }

        // Períodos já ocupados daqui para a frente, para ajudar a escolher datas
        $reservasOcupadas = $equipamento->reservas()
            ->where('reservas.state', 'aprovada')
            ->whereDoesntHave('emprestimo.devolucao')
            ->where(fn (Builder $q) => $q->where('reservas.end_date', '>', now())->orHas('emprestimo'))
            ->orderBy('reservas.start_date')
            ->get();

        $manutencoes = $equipamento->manutencoes()
            ->where(fn (Builder $q) => $q->whereNull('end_date')->orWhere('end_date', '>', now()))
            ->orderBy('start_date')
            ->get();

        return view('catalogo.show', [
            'equipamento' => $equipamento->load('categoria'),
            'verificacao' => $verificacao,
            'reservasOcupadas' => $reservasOcupadas,
            'manutencoes' => $manutencoes,
            'selecao' => SelecaoReserva::doPedido($request),
            'podeReservar' => $request->user()->hasRole(Role::Utilizador),
            // The administrador edits and deletes equipment from the catalogue (RF14, #38)
            'podeGerir' => $request->user()->isAdmin(),
        ]);
    }
}
