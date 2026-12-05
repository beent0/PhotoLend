---
commit: ef186d9
author: JoaoBento
date: 2026-11-04
tags: [changelog, database]
---

# 002 - Migrations from domain model

Back to [[TODO]] · Previous: [[001 - Project Creation]]

## Summary
Database schema created to match the domain model in the project report (section 3 and 4).

## Config (`.env.example`)
- `QUEUE_CONNECTION=database` → `sync`
- `CACHE_STORE=database` → `file`
- Reason: the `cache` and `jobs` migrations were deleted, so those drivers can no longer use the DB.

## Deleted
- `0001_01_01_000001_create_cache_table.php`
- `0001_01_01_000002_create_jobs_table.php`

## Changed: `users`
- `id()` → `id('user_id')`
- `name` → `username` (unique)
- Added `role` (default `utilizador`; other roles: `gestor`, `administrador`)

## Added tables
| Table | PK | Columns | Relations |
|---|---|---|---|
| `categorias` | `category_id` | `category_name`, `description?` | — |
| `equipamentos` | `equipment_id` | `serial_number` (unique), `brand`, `model`, `state` (default `disponivel`), `description?` | `category_id` → `categorias` |
| `reservas` | `reservation_id` | `start_date`, `end_date`, `state` (default `pendente`), `observations?` | `user_id` → `users` |
| `reserva_equipamento` | (`reservation_id`, `equipment_id`) | timestamps | pivot `reservas` ↔ `equipamentos` |
| `emprestimos` | `loan_id` | `picked_up_at`, `due_date` | `reservation_id` (unique) → `reservas`, `manager_id` → `users` |
| `devolucoes` | `return_id` | `returned_at`, `final_state`, `observations?` | `loan_id` (unique) → `emprestimos` |
| `manutencoes` | `maintenance_id` | `start_date`, `end_date?`, `motive` | `equipment_id` → `equipamentos` |

All foreign keys use `cascadeOnDelete()`.

## Known issues left by this change
- `User` model, `UserFactory`, `DatabaseSeeder` still use `name` instead of `username`.
- `User` model does not set `$primaryKey = 'user_id'`.
- No models exist yet for the new tables.
