---
commit: (not committed yet)
author: João Bento
date: 2026-12-08
branch: feat/14-availability
tags: [changelog, models, business-rules]
---

# 020 - Availability check

Back to [[TODO]] · Previous: [[019 - Dashboard queries]]

## Summary
`Equipamento::isAvailable($start, $end)` tells if an equipment can be reserved for a period (RN01 and RN02), ready for reservation creation (#15) and approval (#16).

## Added
- `Equipamento::hasApprovedReservationBetween($start, $end)`: RN01, approved reservation overlapping the period.
- `Equipamento::hasMaintenanceBetween($start, $end)`: RN02, maintenance overlapping the period.
- `Equipamento::isAvailable($start, $end)`: `false` if `inativo`, or RN01, or RN02.
- `tests/Feature/AvailabilityTest.php` (10 tests).

## Changed
- Nothing existing.

## Decisions
- Periods are `[start, end)`: they overlap when `a.start < b.end AND b.start < a.end`, so touching periods are fine.
- A returned loan frees the equipment; an approved reservation with a loan not returned blocks even after its `end_date` (overdue keeps the equipment out).
- Maintenance with `end_date` NULL never ends.
- Guard clauses with Portuguese comments, as in projeto1; these checks return booleans, the callers throw `ValidationException`.
