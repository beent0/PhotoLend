<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Web\WebController;
use App\Http\Requests\StoreCategoriaRequest;
use App\Http\Requests\UpdateCategoriaRequest;
use App\Models\Categoria;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

// RF13: categories (#37). Same validation as the API.
class CategoriaController extends WebController
{
    public function index(): View
    {
        return view('admin.categorias.index', [
            'categorias' => Categoria::withCount('equipamentos')->orderBy('category_name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.categorias.form', ['categoria' => new Categoria]);
    }

    public function store(StoreCategoriaRequest $request): RedirectResponse
    {
        $categoria = Categoria::create($request->validated());

        return redirect()->route('admin.categorias.index')
            ->with('success', "Categoria \"{$categoria->category_name}\" criada.");
    }

    public function edit(Categoria $categoria): View
    {
        return view('admin.categorias.form', ['categoria' => $categoria]);
    }

    public function update(UpdateCategoriaRequest $request, Categoria $categoria): RedirectResponse
    {
        $categoria->update($request->validated());

        return redirect()->route('admin.categorias.index')
            ->with('success', "Categoria \"{$categoria->category_name}\" atualizada.");
    }

    public function destroy(Categoria $categoria): RedirectResponse
    {
        // A chave estrangeira apagaria os equipamentos em cascata: só se apagam categorias vazias
        if (! $categoria->canBeDeleted()) {
            return back()->with('error', 'Não é possível apagar uma categoria com equipamentos.');
        }

        $categoria->delete();

        return back()->with('success', "Categoria \"{$categoria->category_name}\" apagada.");
    }
}
