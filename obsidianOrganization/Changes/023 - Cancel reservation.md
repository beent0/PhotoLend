---
commit: (not committed yet)
author: João Bento
date: 2026-12-08
branch: feat/17-cancel
tags: [changelog, models, business-rules]
---

# 023 - Cancel reservation

Back to [[TODO]] · Previous: [[022 - Approve and refuse reservation]]

## Summary
`Reserva::cancel()` moves a pending or approved reservation to `cancelada` if it was not picked up yet (RF05). Web and API call it.

## Added
- `Reserva::cancel()`: throws `ValidationException` (error on `state`) if the reservation is not `pendente` or `aprovada`, or if it already has an `emprestimo`; otherwise sets `state = cancelada`.
- `tests/Feature/CancelReservationTest.php` (3 tests).

## Changed
- Nothing existing.

## Decisions
- "Picked up" means the reservation has an `emprestimo` row (a picked-up reservation stays `aprovada`).
- Who may cancel (owner of the reservation, or gestor) stays in the controller, like projeto1's `abort(403)`.
- Guard clauses with Portuguese comments, as in projeto1; Web redirects back with the error, API answers 422.
