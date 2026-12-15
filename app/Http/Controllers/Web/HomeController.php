<?php

namespace App\Http\Controllers\Web;

use App\Models\Categoria;
use App\Models\Equipamento;
use Illuminate\View\View;

// Home page (#26): what PhotoLend is, the catalogue by category and how a reservation goes.
class HomeController extends WebController
{
    public function __invoke(): View
    {
        // One row per category: how many equipment it has and one of them with a photo.
        // Inactive equipment is not shown to the utilizador, so it is left out here too.
        $categorias = [];
        foreach (Categoria::orderBy('category_name')->get() as $categoria) {
            $categorias[] = [
                'categoria' => $categoria,
                'total' => $categoria->equipamentos()->where('state', '!=', 'inativo')->count(),
                'exemplo' => $categoria->equipamentos()->where('state', '!=', 'inativo')->has('imagens')->with('imagens')->first(),
            ];
        }

        return view('welcome', [
            // The big photo at the top: an available equipment that has a photo
            'destaque' => Equipamento::with('imagens')->where('state', 'disponivel')->has('imagens')->first(),
            'categorias' => $categorias,
        ]);
    }
}
