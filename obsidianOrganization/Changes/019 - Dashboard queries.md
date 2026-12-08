---
commit: (not committed yet)
author: João Bento
date: 2026-12-08
branch: feat/22-dashboard-queries
tags: [changelog, models, dashboard]
---

# 019 - Dashboard queries

Back to [[TODO]] · Previous: [[018 - Overdue loans scope]]

## Summary
Model queries for the gestor dashboard (RF12) and the user dashboard (RF07), ready for the views (issue #22).

## Added
- `Equipamento::countByState()`: number of equipment per state, e.g. `['disponivel' => 8, 'emprestado' => 2]`.
- `Emprestimo::ongoing()`: loans not returned yet.
- `Reserva::active()`: `pendente` or `aprovada`, `end_date` not passed, loan not returned.
- `tests/Feature/DashboardQueriesTest.php` (5 tests).

## Changed
- `Emprestimo::overdue()` reuses `ongoing()`: overdue is always a subset of ongoing.

## Usage
| Dashboard item | Query |
|---|---|
| Equipment by state (RF12) | `Equipamento::countByState()` |
| Ongoing loans (RF12) | `Emprestimo::ongoing()->with('reserva.user')->get()` |
| Overdue (RF12, RN07) | `Emprestimo::overdue()->with('reserva.user')->get()` |
| Reservations per user (RF12) | `User::withCount('reservas')->orderByDesc('reservas_count')->get()` |
| My active reservations (RF07) | `$user->reservas()->active()->get()` |
| My upcoming returns (RF07) | `Emprestimo::ongoing()->whereRelation('reserva', 'user_id', $user->user_id)->get()` |

## Decisions
- Queries live on the models, not in a service class: the controllers stay one call per item, as in projeto1.
- Reservations per user uses Laravel's `withCount('reservas')`: no new code, one test checks it with the custom keys.
- RF07 history is left to its page (#31).
- No controllers, routes or views here: the dashboards are #36 and the RF07 view.
