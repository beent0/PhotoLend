---
commit: (not committed yet)
author: João Bento
date: 2026-12-08
branch: feat/19-return
tags: [changelog, models, business-rules]
---

# 025 - Register return

Back to [[TODO]] · Previous: [[024 - Pickup creates loan]]

## Summary
`Emprestimo::registerReturn()` records the return of a loan and updates the equipment state (RF10, RN05, RN06). Web and API call it.

## Added
- `Emprestimo::registerReturn(string $finalState, ?string $observations = null)`: throws `ValidationException` if `$finalState` is not `bom`, `danificado` or `incompleto` (error on `final_state`) or if the loan was already returned (error on `state`, RN05). Otherwise, in a transaction, creates the `Devolucao` (`returned_at` = now) and updates every equipment of the reservation (RN06): `disponivel`, or `manutencao` plus an open `Manutencao` (`end_date` null, motive `Reparação após devolução danificada.`) when `danificado`. Returns the return.
- `tests/Feature/ReturnTest.php` (5 tests).

## Changed
- Nothing existing.

## Decisions
- `incompleto` frees the equipment like `bom`; only `danificado` goes to maintenance (same as the seeder).
- The reservation stays `aprovada`; the `devolucao` row says it was returned.
- Guard clauses with Portuguese comments, as in projeto1; Web redirects back with the error, API answers 422.
