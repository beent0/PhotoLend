<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * RF15. Every action is for the administrador only (see routes/api.php).
 */
class UserController extends Controller
{
    /**
     * GET /api/users?search=...&role=...&per_page=...
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'role' => ['nullable', Rule::enum(Role::class)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $users = User::query()
            ->when(trim($filters['search'] ?? ''), fn ($query, string $search) => $query->where(
                fn ($query) => $query->where('username', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")
            ))
            ->when($filters['role'] ?? null, fn ($query, string $role) => $query->where('role', $role))
            ->orderBy('username')
            // Paginated: unlike categorias, the user list keeps growing.
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();

        return UserResource::collection($users);
    }

    public function show(User $user): UserResource
    {
        return new UserResource($user);
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = new User($request->validated());
        $user->forceFill($request->safe()->only('role'))->save();

        return (new UserResource($user->refresh()))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateUserRequest $request, User $user): UserResource
    {
        $user->fill($request->validated())->forceFill($request->safe()->only('role'))->save();

        // A new password logs the user out of every API client (e.g. a leaked password).
        // When admins change their own, the token making this request survives.
        if ($request->has('password')) {
            $current = $request->user()->currentAccessToken();

            $user->tokens()
                ->when($request->user()->is($user) && $current instanceof PersonalAccessToken,
                    fn ($query) => $query->whereKeyNot($current->getKey()))
                ->delete();
        }

        return new UserResource($user);
    }

    public function destroy(Request $request, User $user): Response|JsonResponse
    {
        // Same reason as the role rule in UpdateUserRequest: never lock the admins out.
        if ($request->user()->is($user)) {
            return response()->json([
                'message' => 'Não pode apagar a sua própria conta.',
            ], 409);
        }

        if (! $user->canBeDeleted()) {
            return response()->json([
                'message' => 'Não é possível apagar um utilizador com reservas ou empréstimos registados.',
            ], 409);
        }

        // personal_access_tokens is polymorphic (no FK), so tokens would outlive the user.
        DB::transaction(function () use ($user) {
            $user->tokens()->delete();
            $user->delete();
        });

        return response()->noContent();
    }
}
