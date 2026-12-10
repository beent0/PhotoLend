<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCategoriaRequest;
use App\Http\Requests\UpdateCategoriaRequest;
use App\Http\Resources\CategoriaResource;
use App\Models\Categoria;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

// RF13: qualquer utilizador lê, só o administrador escreve (ver routes/api.php).
class CategoriaController extends Controller
{
    // GET /api/categorias?search=...
    public function index(Request $request)
    {
        $query = Categoria::withCount('equipamentos');

        // Pesquisa opcional pelo nome
        if ($request->filled('search')) {
            $query->where('category_name', 'like', '%'.trim($request->search).'%');
        }

        $categorias = $query->get();

        // Ordenar em PHP sem acentos: o SQLite põe "Áudio" depois de "Z"
        $categorias = $categorias->sortBy(function ($categoria) {
            return Str::lower(Str::ascii($categoria->category_name));
        })->values();

        return CategoriaResource::collection($categorias);
    }

    // GET /api/categorias/{categoria}
    public function show(Categoria $categoria)
    {
        $categoria->loadCount('equipamentos');

        return new CategoriaResource($categoria);
    }

    // POST /api/categorias
    public function store(StoreCategoriaRequest $request)
    {
        $categoria = Categoria::create($request->validated());

        return (new CategoriaResource($categoria))->response()->setStatusCode(201);
    }

    // PUT/PATCH /api/categorias/{categoria}
    public function update(UpdateCategoriaRequest $request, Categoria $categoria)
    {
        $categoria->update($request->validated());

        return new CategoriaResource($categoria);
    }

    // DELETE /api/categorias/{categoria}
    public function destroy(Categoria $categoria)
    {
        // A regra está no modelo; aqui só se traduz para 409
        if (! $categoria->canBeDeleted()) {
            return response()->json([
                'message' => 'Não é possível apagar uma categoria com equipamento associado.',
            ], 409);
        }

        $categoria->delete();

        return response()->noContent();
    }
}
