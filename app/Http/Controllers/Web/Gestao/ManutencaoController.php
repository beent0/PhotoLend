<?php

namespace App\Http\Controllers\Web\Gestao;

use App\Http\Controllers\Web\WebController;
use App\Http\Requests\StoreManutencaoRequest;
use App\Http\Requests\UpdateManutencaoRequest;
use App\Models\Equipamento;
use App\Models\Manutencao;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// RF11: maintenance periods (#35). The rules are in Equipamento::startMaintenance() and Manutencao.
class ManutencaoController extends WebController
{
    public function index(Request $request): View
    {
        $filtros = $request->validate([
            'estado' => ['nullable', Rule::in(['em_curso', 'agendada', 'terminada', 'todas'])],
        ]);

        $estado = $filtros['estado'] ?? 'em_curso';
        $agora = now();

        $query = Manutencao::with('equipamento.categoria');

        // As mesmas fronteiras de Manutencao::finish() e canBeDeleted()
        match ($estado) {
            'em_curso' => $query->where('start_date', '<=', $agora)
                ->where(fn (Builder $q) => $q->whereNull('end_date')->orWhere('end_date', '>', $agora))
                ->orderBy('start_date'),
            'agendada' => $query->where('start_date', '>', $agora)->orderBy('start_date'),
            'terminada' => $query->whereNotNull('end_date')->where('end_date', '<=', $agora)->orderByDesc('end_date'),
            default => $query->orderByDesc('start_date'),
        };

        return view('gestao.manutencoes.index', [
            'manutencoes' => $query->paginate(15)->withQueryString(),
            'estado' => $estado,
        ]);
    }

    public function create(Request $request): View
    {
        return view('gestao.manutencoes.create', [
            'equipamentos' => Equipamento::with('categoria')->orderBy('brand')->orderBy('model')->get(),
            'escolhido' => $request->integer('equipamento') ?: null,
        ]);
    }

    public function store(StoreManutencaoRequest $request): RedirectResponse
    {
        $equipamento = Equipamento::findOrFail($request->validated('equipment_id'));

        // Recusa períodos com reservas aprovadas; se começa já, o equipamento passa a "em manutenção"
        $equipamento->startMaintenance(
            $request->validated('motive'),
            $request->validated('start_date'),
            $request->validated('end_date'),
        );

        return redirect()->route('gestao.manutencoes.index', ['estado' => 'todas'])
            ->with('success', 'Manutenção registada.');
    }

    public function edit(Manutencao $manutencao): View|RedirectResponse
    {
        if ($this->terminada($manutencao)) {
            return redirect()->route('gestao.manutencoes.index')->with('error', 'Esta manutenção já foi terminada.');
        }

        return view('gestao.manutencoes.edit', ['manutencao' => $manutencao->load('equipamento')]);
    }

    public function update(UpdateManutencaoRequest $request, Manutencao $manutencao): RedirectResponse
    {
        $dados = $request->validated();

        // O formulário envia sempre o fim; só se passa se mudou, para não voltar a validar o que já estava
        if (array_key_exists('end_date', $dados) && $this->mesmaData($dados['end_date'], $manutencao->end_date)) {
            unset($dados['end_date']);
        }

        $manutencao->updateDetails($dados);

        return redirect()->route('gestao.manutencoes.index', ['estado' => 'todas'])
            ->with('success', 'Manutenção atualizada.');
    }

    public function finish(Manutencao $manutencao): RedirectResponse
    {
        return $this->executar(fn () => $manutencao->finish(), 'Manutenção terminada.');
    }

    public function destroy(Manutencao $manutencao): RedirectResponse
    {
        // Só se apaga uma manutenção que ainda não começou; depois disso é histórico
        if (! $manutencao->canBeDeleted()) {
            return back()->with('error', 'Só é possível apagar uma manutenção que ainda não começou.');
        }

        $manutencao->delete();

        return back()->with('success', 'Manutenção apagada.');
    }

    private function terminada(Manutencao $manutencao): bool
    {
        return $manutencao->end_date !== null && $manutencao->end_date->lte(now());
    }

    private function mesmaData(?string $nova, ?Carbon $atual): bool
    {
        if ($nova === null || $atual === null) {
            return $nova === null && $atual === null;
        }

        return Carbon::parse($nova)->format('Y-m-d H:i') === $atual->format('Y-m-d H:i');
    }
}
