---
commit: (not committed yet)
author: João Bento
date: 2026-12-08
branch: feat/88-date-validation
tags: [changelog, validation, business-rules]
---

# 028 - Reject empty and past periods

Back to [[TODO]] · Previous: [[027 - Business rules tests]]

## Summary
A reservation or maintenance whose end equals its start is now rejected (the period is empty), and a reservation cannot start in the past.

## Added
- `Reserva::book()` guard: start before the current minute is rejected (`start_date`).
- Migration `2026_12_08_000000_require_end_after_start.php`: MySQL CHECK constraints now require `end_date > start_date`.
- Tests for equal dates (reservation, maintenance), past start and start = now.

## Changed
- `Reserva::book()` and `Equipamento::startMaintenance()` reject `end <= start` with a new message.
- `Reserva::scopeActive()` uses `end_date > now()`.
- Tests that used past or equal dates now use future dates (`test_same_day_period_is_allowed`, RN07).

## Decisions
- Periods are `[start, end)` ([[020 - Availability check]]), so equal dates are an empty period.
- The past check compares with the start of the current minute, so a form submitted "now" passes.
- Maintenance may start in the past: it records repairs already underway.
- Pickup outside the reservation window is left to the group.
- The migration uses `DROP CONSTRAINT`, not `DROP CHECK`: XAMPP ships MariaDB 10.4, which has no `DROP CHECK`; MySQL 8.0.19+ accepts both. Tested `up`, `down` and the full suite on MariaDB 10.4.32.
