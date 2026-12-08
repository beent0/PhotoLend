---
commit: (not committed yet)
author: João Bento
date: 2026-12-08
branch: feat/20-maintenance
tags: [changelog, models, business-rules]
---

# 026 - Maintenance makes equipment unavailable

Back to [[TODO]] · Previous: [[025 - Register return]]

## Summary
Equipment can be put in maintenance for a period and taken out again (RF11, RN02). While a maintenance overlaps a period, `isAvailable()` is false (already done in [[020 - Availability check]]). Web and API call these methods.

## Added
- `Equipamento::startMaintenance(string $motive, $start, $end = null)`: throws `ValidationException` if `$end` is before `$start` (error on `end_date`) or if the equipment has an approved reservation in the period (error on `start_date`; no `$end` means open-ended, checked against a far-future date). Creates the `Manutencao`; if `$start` is not in the future, the equipment `state` becomes `manutencao`. Runs in a transaction.
- `Manutencao::finish()`: throws if it was already finished (`end_date` not null and not in the future; error on `end_date`). Otherwise, in a transaction, sets `end_date` = now and sets the equipment to `disponivel` only if it is `manutencao` and has no other open maintenance.
- `tests/Feature/MaintenanceTest.php` (9 tests).

## Changed
- Nothing existing.

## Decisions
- A maintenance scheduled for the future can be finished early (`end_date` = now).
- `finish()` never overwrites `emprestado` or `inativo`.
- A maintenance that starts in the future does not change the equipment state; it only blocks its period through `isAvailable()`.
- Guard clauses with Portuguese comments, as in projeto1; Web redirects back with the error, API answers 422.
