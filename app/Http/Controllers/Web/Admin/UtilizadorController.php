<?php

namespace App\Http\Controllers\Web\Admin;

use App\Enums\Role;
use App\Http\Controllers\Web\WebController;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use App\View\Estado;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// RF15: users list and role change (#39).
class UtilizadorController extends WebController
{
    public function index(Request $request): View|string
    {
        $filtros = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'papel' => ['nullable', Rule::enum(Role::class)],
        ]);

        $query = User::withCount('reservas')->orderBy('username');

        if (filled($filtros['search'] ?? null)) {
            $termo = '%'.trim($filtros['search']).'%';
            $query->where(fn (Builder $q) => $q->where('username', 'like', $termo)->orWhere('email', 'like', $termo));
        }

        if (filled($filtros['papel'] ?? null)) {
            $query->where('role', $filtros['papel']);
        }

        return view('admin.utilizadores.index', [
            'utilizadores' => $query->paginate(15)->withQueryString(),
            'papeis' => Estado::opcoes('papel'),
        ])->fragmentIf($request->ajax(), 'resultados'); // live filters (filtrosAoVivo)
    }

    // Só o papel muda aqui. UpdateUserRequest impede o administrador de tirar o papel a si próprio.
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $request->validate(['role' => ['required']]);

        // O role não é fillable (nota 016), por isso é atribuído à parte
        $user->role = $request->validated('role');
        $user->save();

        return back()->with('success', "O papel de {$user->username} passou a ".Estado::label('papel', $user->role->value).'.');
    }
}
