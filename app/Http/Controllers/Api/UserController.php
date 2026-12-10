<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Laravel\Sanctum\PersonalAccessToken;

// RF15: todas as ações são só para o administrador (ver routes/api.php).
class UserController extends Controller
{
    // GET /api/users?search=...&role=...&per_page=...
    public function index(Request $request)
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'role' => ['nullable', Rule::enum(Role::class)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = User::orderBy('username');

        // Pesquisa opcional no username ou no email
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('username', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%');
            });
        }

        // Filtro opcional por perfil
        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        // Paginado: ao contrário das categorias, a lista de utilizadores cresce sempre
        $users = $query->paginate($request->input('per_page', 15))->withQueryString();

        return UserResource::collection($users);
    }

    // GET /api/users/{user}
    public function show(User $user)
    {
        return new UserResource($user);
    }

    // POST /api/users
    public function store(StoreUserRequest $request)
    {
        $user = new User($request->validated());

        // O role não é fillable (ver User), por isso é atribuído à parte
        if ($request->has('role')) {
            $user->role = $request->role;
        }
        $user->save();

        return (new UserResource($user->refresh()))->response()->setStatusCode(201);
    }

    // PUT/PATCH /api/users/{user}
    public function update(UpdateUserRequest $request, User $user)
    {
        $user->fill($request->validated());
        if ($request->has('role')) {
            $user->role = $request->role;
        }
        $user->save();

        // Password nova termina as sessões da API (ex.: password roubada)
        if ($request->has('password')) {
            $tokens = $user->tokens();

            // Se o admin muda a própria password, o token deste pedido continua válido
            $current = auth()->user()->currentAccessToken();
            if ($user->user_id == auth()->user()->user_id && $current instanceof PersonalAccessToken) {
                $tokens->where('id', '!=', $current->id);
            }

            $tokens->delete();
        }

        return new UserResource($user);
    }

    // DELETE /api/users/{user}
    public function destroy(User $user)
    {
        // Nunca deixar os administradores sem acesso
        if ($user->user_id == auth()->user()->user_id) {
            return response()->json([
                'message' => 'Não pode apagar a sua própria conta.',
            ], 409);
        }

        // A regra está no modelo; aqui só se traduz para 409
        if (! $user->canBeDeleted()) {
            return response()->json([
                'message' => 'Não é possível apagar um utilizador com reservas ou empréstimos registados.',
            ], 409);
        }

        // Os tokens não têm chave estrangeira, por isso apagam-se à mão
        DB::transaction(function () use ($user) {
            $user->tokens()->delete();
            $user->delete();
        });

        return response()->noContent();
    }
}
