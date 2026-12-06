---
commit: (not committed yet)
author: Yuri Moreira
date: 2026-12-07
branch: feature/role-middleware
tags: [changelog, auth]
---

# 005 - Role middleware

Back to [[TODO]] · Previous: [[004 - API base (Sanctum auth)]]

## Summary
Authorization by role (RNF04), shared by web and API routes.

## Added
- `app/Enums/Role.php`: `Utilizador`, `Gestor`, `Administrador` (values are the strings stored in `users.role`)
- `app/Http/Middleware/EnsureUserHasRole.php`, alias `role` in `bootstrap/app.php`
- `tests/Unit/UserRoleTest.php` (5 tests), `tests/Feature/RoleMiddlewareTest.php` (6 tests)

## Changed
- `User`: `role` cast to `Role`; `hasRole(Role ...$roles)`, `isGestor()`, `isAdmin()`
- `UserFactory`: default `Role::Utilizador`; states `gestor()` and `administrador()`

## How to use
Always after an auth middleware. List every role that may pass (no hierarchy: admin does **not** pass `role:gestor` automatically).

```php
// API
Route::middleware(['auth:sanctum', 'role:administrador'])->group(function () {
    Route::apiResource('categorias', CategoriaController::class)->except(['index', 'show']);
});
Route::middleware(['auth:sanctum', 'role:gestor,administrador'])->group(function () {
    Route::post('reservas/{reserva}/aprovar', [ReservaController::class, 'approve']);
});

// Web (Manuel)
Route::middleware(['auth', 'role:gestor,administrador'])->group(function () { /* gestor pages */ });
```

In code: `$user->isGestor()`, `$user->isAdmin()`, `$user->hasRole(Role::Gestor, Role::Administrador)`. Compare with the enum, not strings: `$user->role === Role::Gestor`.

## Responses
| Case | API | Web |
|---|---|---|
| Not logged in | `401 {"message":"Unauthenticated."}` | redirect to login (after Breeze) |
| Wrong role | `403 {"message":"Não tem permissão para aceder a este recurso."}` | 403 page |
| Typo in route (`role:gesto`) | `ValueError` (500), so it is caught in development | same |

## Decisions
- Enum instead of loose strings: typos are caught, IDE autocompletes, one list of valid roles (also for validation later: `Rule::enum(Role::class)`).
- Explicit role list, no hierarchy: each route says exactly who passes; easy to read and to defend.
