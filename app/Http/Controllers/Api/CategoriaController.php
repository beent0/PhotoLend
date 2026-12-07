<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCategoriaRequest;
use App\Http\Requests\UpdateCategoriaRequest;
use App\Http\Resources\CategoriaResource;
use App\Models\Categoria;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * RF13. Read: any authenticated user. Write: administrador (see routes/api.php).
 */
class CategoriaController extends Controller
{
    /**
     * GET /api/categorias?search=...
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $categorias = Categoria::query()
            ->withCount('equipamentos')
            ->when($request->string('search')->trim()->value(), fn ($query, string $search) => $query->where('category_name', 'like', "%{$search}%"))
            ->get()
            // Sorted in PHP ignoring accents: SQLite puts "Áudio" after "Z".
            // The list is small (a handful of categories), so this is cheap.
            ->sortBy(fn (Categoria $categoria) => Str::lower(Str::ascii($categoria->category_name)))
            ->values();

        return CategoriaResource::collection($categorias);
    }

    public function show(Categoria $categoria): CategoriaResource
    {
        return new CategoriaResource($categoria->loadCount('equipamentos'));
    }

    public function store(StoreCategoriaRequest $request): JsonResponse
    {
        $categoria = Categoria::create($request->validated());

        return (new CategoriaResource($categoria))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateCategoriaRequest $request, Categoria $categoria): CategoriaResource
    {
        $categoria->update($request->validated());

        return new CategoriaResource($categoria);
    }

    public function destroy(Categoria $categoria): Response|JsonResponse
    {
        if (! $categoria->canBeDeleted()) {
            return response()->json([
                'message' => 'Não é possível apagar uma categoria com equipamento associado.',
            ], 409);
        }

        $categoria->delete();

        return response()->noContent();
    }
}
