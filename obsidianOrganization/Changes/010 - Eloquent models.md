---
commit: (not committed yet)
author: João Bento
date: 2026-12-07
branch: feat/7-models
tags: [changelog, models]
---

# 010 - Eloquent models

Back to [[TODO]] · Previous: [[009 - Users API]]

## Summary
Eloquent models for the four tables that had none: `Reserva`, `Emprestimo`, `Devolucao`, `Manutencao`. Relations are not part of this change.

## Added
- `Reserva` (`reservas`, key `reservation_id`)
- `Emprestimo` (`emprestimos`, key `loan_id`)
- `Devolucao` (`devolucoes`, key `return_id`)
- `Manutencao` (`manutencoes`, key `maintenance_id`)
- `tests/Feature/ModelsTest.php` (6 tests)

## Decisions
- **Course reference style**: `$fillable` property and `casts()` method, not the `#[Fillable]` attribute used in `Categoria`/`User`. Both work in Laravel 12.
- **Explicit `$table` on every model**: Laravel would guess `devolucaos` and `manutencaos`. Set on all four for consistency.
- **Every `dateTime` column cast to `datetime`**, so business rules (overlap `[start, end)`) compare Carbon objects.
- **`Equipamento` unchanged**: it already had table, key and fillable.

## Next
- Relations (#8), then replace the query builder in `User::canBeDeleted()` with relations.
- Factories (#11).
