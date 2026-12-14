<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Web\WebController;
use App\Http\Requests\StoreEquipamentoRequest;
use App\Http\Requests\UpdateEquipamentoRequest;
use App\Models\Categoria;
use App\Models\Equipamento;
use App\Services\ImagensEquipamento;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

// RF14: equipment (#38). Same validation as the API. The list is the catalogue (CatalogoController).
class EquipamentoController extends WebController
{
    public function create(): View
    {
        return view('admin.equipamentos.form', [
            'equipamento' => new Equipamento(['state' => 'disponivel']),
            'categorias' => Categoria::orderBy('category_name')->get(),
        ]);
    }

    public function store(StoreEquipamentoRequest $request, ImagensEquipamento $imagens): RedirectResponse
    {
        ImagensEquipamento::validar($request);

        $equipamento = Equipamento::create($request->validated());
        $imagens->guardar($equipamento, $request->file('imagens', []), ImagensEquipamento::ordemDoPedido($request));

        return redirect()->route('catalogo.index')
            ->with('success', "Equipamento {$equipamento->brand} {$equipamento->model} criado.");
    }

    public function edit(Equipamento $equipamento): View
    {
        return view('admin.equipamentos.form', [
            'equipamento' => $equipamento->load('imagens'),
            'categorias' => Categoria::orderBy('category_name')->get(),
        ]);
    }

    public function update(UpdateEquipamentoRequest $request, Equipamento $equipamento, ImagensEquipamento $imagens): RedirectResponse
    {
        ImagensEquipamento::validar($request);
        $dados = $request->validated();

        // Emprestado e em manutenção são estados dos fluxos de levantamento e manutenção:
        // enquanto durarem, o administrador não os muda (a mesma regra da API)
        if (in_array($equipamento->state, ['emprestado', 'manutencao'], true)) {
            if (isset($dados['state']) && $dados['state'] !== $equipamento->state) {
                throw ValidationException::withMessages([
                    'state' => 'Não é possível alterar o estado de um equipamento emprestado ou em manutenção.',
                ]);
            }
            unset($dados['state']);
        }

        $equipamento->update($dados);
        $imagens->guardar($equipamento, $request->file('imagens', []), ImagensEquipamento::ordemDoPedido($request));

        return redirect()->route('catalogo.index')
            ->with('success', "Equipamento {$equipamento->brand} {$equipamento->model} atualizado.");
    }

    public function destroy(Equipamento $equipamento): RedirectResponse
    {
        // Com reservas ou manutenções, o equipamento guarda histórico e não se apaga
        if (! $equipamento->canBeDeleted()) {
            return back()->with('error', 'Não é possível apagar um equipamento com reservas ou manutenções. Pode marcá-lo como inativo.');
        }

        $equipamento->delete();

        return back()->with('success', "Equipamento {$equipamento->brand} {$equipamento->model} apagado.");
    }
}
