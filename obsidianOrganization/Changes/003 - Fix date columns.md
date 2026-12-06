---
commit: 651c099 (merged in PR #1, #2)
author: JoaoBento
date: 2026-12-05
tags: [changelog, database]
---

# 003 - Fix date columns

Back to [[TODO]] · Previous: [[002 - Migrations from domain model]]

## Why
Teacher flagged that dates were wrongly defined. Problems found:
- `reservas` used `date`, `emprestimos` used `dateTime`: overdue check (RN07) wrong for a whole day.
- `emprestimos.due_date` duplicated `reservas.end_date` and could drift apart.
- No DB check for end ≥ start (RN03).
- App timezone was `UTC`; the Azores are UTC-1, so stored times were 1 hour off.

## Changes
- `reservas.start_date`, `end_date`: `date` → `dateTime`
- `manutencoes.start_date`, `end_date`: `date` → `dateTime` (same precision as reservations, so RN02 overlap works). `end_date` null = open-ended maintenance.
- `emprestimos.due_date`: **removed**. Loan is due at its reservation's `end_date` (RN07: overdue = `reservas.end_date < now()` and no `devolucoes` row).
- CHECK constraints (MySQL only): `chk_reservas_dates` (`end_date >= start_date`), `chk_manutencoes_dates` (`end_date IS NULL OR end_date >= start_date`). SQLite skips them, so form validation is still required.
- `config/app.php`: `'timezone' => 'UTC'` → `'Atlantic/Azores'`

## Still to decide
- Overlap rule (RN01/RN02): treat periods as `[start, end)`. Two periods overlap when `a.start < b.end AND b.start < a.end`. Then a reservation ending 10:00 and another starting 10:00 do not clash.
- Report: update domain model diagram (remove `due_date` from Empréstimos).
