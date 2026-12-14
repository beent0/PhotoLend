---
commit: (not committed yet)
author: João Bento
date: 2026-12-14
branch: feat/125-gates
tags: [changelog, auth]
---

# 041 - Authorization with Gates

Back to [[TODO]] · Previous: [[040 - Web pages for every role]]

## Summary
Authorization now follows the course's ficha 6 and the reference project (projeto1): Gates defined in `AppServiceProvider` and the `can:` route middleware. It replaces the `role:` middleware of [[005 - Role middleware]] (issue #125).

## Added
- **4 Gates** in `AppServiceProvider::boot()` (`Gate::define`):
  - `reservar`: only the utilizador (reservations and history).
  - `gerir`: gestor and administrador (reservations, loans, maintenance).
  - `administrar`: only the administrador (categories, equipment, users).
  - `aceder-reserva` (user + reservation): the owner, the gestor or the administrador.
- `Gate::defaultDenialResponse(Response::deny('Não tem permissão para aceder a este recurso.'))`: every 403 keeps the Portuguese message that `docs/api.md` and the 403 page rely on.
- `tests/Feature/GatesTest.php`: each gate for each role, `aceder-reserva` for owner, gestor, admin and another utilizador, plus a real API route (403 JSON message) and a real Web route (403 for the wrong role).
- `bootstrap/app.php`: `redirectGuestsTo` (visitor goes to the login) and `redirectUsersTo` (a logged-in user who opens login or register goes to the Painel). Same destinations as before; API requests still get 401 JSON.

## Changed
- Routes (`routes/web.php`, `routes/api.php`): `role:utilizador` → `can:reservar`, `role:gestor,administrador` → `can:gerir`, `role:administrador` → `can:administrar`.
- Reservation owner check: `Gate::authorize('aceder-reserva', $reserva)` in the API `show()` and `destroy()`; `Gate::allowIf(...)` in the Web `destroy()` (only the owner cancels there).
- UI and controllers that repeated a gate's rule now use it: `@can('reservar')` in `welcome.blade.php`, `$user->can(...)` in `App\View\Navigation`, `CatalogoController`, `DashboardController` and the equipment and reservation API controllers.
- `Categoria`, `Equipamento` and `EquipamentoImagem` use `protected $fillable` instead of the `#[Fillable]` attribute, like the other models and projeto1.
- Report, `docs/defesa-manuel.md` and the 403 page comment describe Gates.

## Removed
- `EnsureUserHasRole` middleware, its `role` alias and `tests/Feature/RoleMiddlewareTest.php` (the typo and guest cases tested only that middleware).

## Decisions
- Gates over the old middleware: it is what the course teaches and what the reference project does, and the rule lives in one place that routes, controllers and views share.
- `User::hasRole()`, `isAdmin()` and `isGestor()` stay: the Gates and some rules that are not a gate (e.g. an administrador cannot delete their own account) use them.
