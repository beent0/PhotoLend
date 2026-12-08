---
commit: (not committed yet)
author: João Bento
date: 2026-12-08
branch: feat/21-overdue-scope
tags: [changelog, models, business-rules]
---

# 018 - Overdue loans scope

Back to [[TODO]] · Previous: [[017 - MySQL as default database]]

## Summary
`Emprestimo::overdue()` lists the loans not yet returned whose reservation already ended (RN07, issue #21).

## Added
- `Emprestimo::scopeOverdue()`: no `devolucao` and `reserva.end_date < now()`.
- `tests/Feature/OverdueScopeTest.php` (3 tests): past end date without return is overdue; returned loan is not; loan still within its dates is not.

## Changed
- `SeederTest::test_there_is_exactly_one_overdue_loan` uses the scope instead of its own copy of the query.

## Decisions
- Classic `scopeOverdue` method instead of the `#[Scope]` attribute. projeto1 has no scopes, so the long-standing Laravel form was chosen.
- Scope on `Emprestimo`, not `Reserva`: a loan is what can be overdue, and the gestor dashboard (RF12) lists loans.
- `end_date < now()` compares the full datetime, so a loan is overdue as soon as its end time passes.

## Next
- Dashboard queries (RF07, RF12) can reuse `Emprestimo::overdue()`.
