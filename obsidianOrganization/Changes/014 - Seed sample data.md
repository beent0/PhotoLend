---
commit: (not committed yet)
author: João Bento
date: 2026-12-07
branch: feat/12-seed-data
tags: [changelog, seeders]
---

# 014 - Seed sample data

Back to [[TODO]] · Previous: [[013 - Factories]]

## Summary
`php artisan migrate:fresh --seed` now fills the database with a full demo dataset: users of every role, the four categories, twelve equipment items, and reservations at every stage of the lifecycle (pending, approved, refused, cancelled, in course, overdue, returned ok, returned damaged).

## Added
- `EquipamentoSeeder`: 3 items per category, one `inativo`, one closed past maintenance
- `ReservaSeeder`: 8 reservation scenarios with loans, returns and an open maintenance
- `DatabaseSeeder`: 4 extra utilizadores, calls the three seeders in order
- `tests/Feature/SeederTest.php` (5 tests)

## Decisions
- **Dates relative to `now()`**: "in course" and "overdue" stay true whenever the seed runs.
- **Each equipment in at most one reservation**: RN01 (no overlapping reservations) holds trivially.
- **Stored equipment state only for `emprestado`/`manutencao`/`inativo`**: `reservado` is left to the availability rule (#14), since state values are still open in #3.
- **Vocabulary used**:
  - `Reserva.state`: `pendente`, `aprovada`, `recusada`, `cancelada`
  - `Equipamento.state`: `disponivel`, `emprestado`, `manutencao`, `inativo`
  - `Devolucao.final_state`: `bom`, `danificado`, `incompleto`
- **Demo accounts unchanged**: `testuser`, `gestor`, `admin`, password `password`.
- **How to run**: `php artisan migrate:fresh --seed`.

## Next
- Business rules (#14).
