<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * RNF04: only lets the request through when the user has one of the given roles.
 *
 * Usage, always after an auth middleware:
 *   ->middleware(['auth:sanctum', 'role:gestor,administrador'])
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            // API answers 401 JSON, web redirects to login.
            throw new AuthenticationException;
        }

        // Role::from throws on a typo like 'role:gesto', so a wrong route fails loudly.
        $allowed = array_map(fn (string $role) => Role::from($role), $roles);

        if (! $user->hasRole(...$allowed)) {
            abort(403, 'Não tem permissão para aceder a este recurso.');
        }

        return $next($request);
    }
}
