---
commit: (not committed yet)
author: João Bento
date: 2026-12-08
branch: feat/18-pickup
tags: [changelog, models, business-rules]
---

# 024 - Pickup creates loan

Back to [[TODO]] · Previous: [[023 - Cancel reservation]]

## Summary
`Reserva::pickUp($gestor)` turns an approved reservation into a loan and marks its equipment as `emprestado` (RF09, RN04). Web and API call it.

## Added
- `Reserva::pickUp(User $gestor)`: throws `ValidationException` (error on `state`) if the reservation is not `aprovada` or already has an `emprestimo`. Otherwise, in a transaction, creates the `Emprestimo` (`manager_id` = gestor, `picked_up_at` = now) and sets every equipment `state = emprestado`. Returns the loan.
- `tests/Feature/PickupTest.php` (3 tests).

## Changed
- Nothing existing.

## Decisions
- The reservation stays `aprovada` after pickup; the `emprestimo` row says it was picked up.
- The "one loan per reservation" rule is also guaranteed by the unique key on `emprestimos.reservation_id`.
- The gestor role check stays in the route middleware.
- Guard clauses with Portuguese comments, as in projeto1; Web redirects back with the error, API answers 422.
