---
commit: (not committed yet)
author: João Bento
date: 2026-12-08
branch: feat/16-approve-refuse
tags: [changelog, models, business-rules]
---

# 022 - Approve and refuse reservation

Back to [[TODO]] · Previous: [[021 - Create reservation]]

## Summary
`Reserva::approve()` and `Reserva::refuse()` move a pending reservation to `aprovada` or `recusada` (RF08). Approving re-checks RN01/RN02 for every equipment. Web and API call them.

## Added
- `Reserva::approve()`: throws `ValidationException` if not `pendente` (error on `state`) or if any equipment is no longer available for the period (error on `equipamentos`, names `brand model (serial_number)`); otherwise sets `state = aprovada`.
- `Reserva::refuse()`: throws if not `pendente` (error on `state`); otherwise sets `state = recusada`.
- `tests/Feature/ApproveReservationTest.php` (6 tests).

## Changed
- Nothing existing.

## Decisions
- The re-check uses `Equipamento::isAvailable($start, $end)`. The reservation is still `pendente`, so it never blocks itself.
- Two pending reservations for the same equipment and period: the first approval wins, the second fails on `equipamentos`.
- Who may approve/refuse (gestor role) stays in the route middleware.
- Guard clauses with Portuguese comments, as in projeto1; Web redirects back with the error, API answers 422.
