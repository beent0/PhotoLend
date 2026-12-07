---
commit: (not committed yet)
author: João Bento
date: 2026-12-07
branch: feat/11-factories
tags: [changelog, factories]
---

# 013 - Factories

Back to [[TODO]] · Previous: [[012 - Eloquent relations]]

## Summary
Factories for the four models that had none: `Reserva`, `Emprestimo`, `Devolucao`, `Manutencao`. Every model now has a factory (RNF02).

## Added
- `ReservaFactory` (state `aprovada()`)
- `EmprestimoFactory`
- `DevolucaoFactory`
- `ManutencaoFactory`
- `tests/Feature/FactoriesTest.php` (4 tests)

## Changed
- `UserTest` and `ModelsTest` use the factories instead of raw inserts and `Model::create` where exact values do not matter.

## Decisions
- **Deterministic defaults** (`pendente`, `bom`), like `EquipamentoFactory`'s `disponivel`, so tests stay stable.
- **`aprovada()` state** on `Reserva`: only an approved reservation produces a loan (RN04), so `EmprestimoFactory` uses it.
- **End date computed from start** in one call, so end >= start always holds (RN03).
- **Plain foreign keys, not relations**, so this branch does not depend on #8.
- `Categoria`, `Equipamento` and `User` factories already existed.

## Next
- Seeder.
