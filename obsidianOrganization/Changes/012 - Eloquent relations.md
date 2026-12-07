---
commit: (not committed yet)
author: João Bento
date: 2026-12-07
branch: feat/8-relations
tags: [changelog, models]
---

# 012 - Eloquent relations

Back to [[TODO]] · Previous: [[011 - Web auth with Breeze]]

## Summary
Eloquent relations between all models, with explicit keys. `User::canBeDeleted()` now uses relations instead of the query builder.

## Added
- `User`: `reservas()`, `emprestimosRegistados()`
- `Equipamento`: `reservas()` (many-to-many), `manutencoes()`
- `Reserva`: `user()`, `equipamentos()` (many-to-many), `emprestimo()`
- `Emprestimo`: `reserva()`, `manager()`, `devolucao()`
- `Devolucao`: `emprestimo()`
- `Manutencao`: `equipamento()`
- `tests/Feature/RelationsTest.php` (5 tests)

## Changed
- `User::canBeDeleted()` uses `reservas()` and `emprestimosRegistados()`; the `DB` import is gone.
- `Equipamento`: removed the outdated "minimal model" docblock.

## Decisions
- **Explicit keys on every relation**: all primary keys are custom, so Laravel would guess names like `user_user_id`.
- **Inverse relations added too**: the availability rules (RN01/RN02) need `Equipamento->reservas` and `Equipamento->manutencoes`.
- **Style follows `Categoria`** (typed returns, `Model::class`) rather than projeto1's string class names, since the repo already uses it.
- **Pivot `withTimestamps()`**: `reserva_equipamento` has timestamps.
- **`canBeDeleted` switched to relations**, as planned in [[010 - Eloquent models]].

## Next
- Factories (#11).
