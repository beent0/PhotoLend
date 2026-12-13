---
commit: (not committed yet)
author: Yuri Moreira
date: 2026-12-13
branch: feat/48-emprestimos-api
tags: [changelog, api, emprestimos]
---

# 035 - Emprestimos API

Back to [[TODO]] · Previous: [[034 - Reservas API]]

## Summary
`/api/emprestimos` (RF09, RF12): the gestor and the administrador register the pickup of an approved reservation and list the loans, including the ones in progress and the overdue ones. The controller calls `Reserva::pickUp()` and the scopes `ongoing()` and `overdue()` of the model, see [[024 - Pickup creates loan]] and [[018 - Overdue loans scope]].

## Added
- `EmprestimoController`, `EmprestimoResource`, `DevolucaoResource`, `StoreEmprestimoRequest` and one explicit route per endpoint.
- `GET /emprestimos` (`?em_curso=1`, `?atrasados=1`, `?per_page=`), `GET /emprestimos/{id}` and `POST /emprestimos` with `{reservation_id}`.
- `tests/Feature/Api/EmprestimoTest.php` (13 tests) and an Emprestimos section in `docs/api.md`.

## Decisions
- Only the gestor and the administrador can read or create loans: all three routes are inside `role:gestor,administrador`, so there is no owner check.
- The two filters map one to one to the existing scopes, so no new query was written.
- Each loan comes with its `reserva` (with `user` and `equipamentos`), the `manager` and the `devolucao` (`null` until the return). `DevolucaoResource` is created here and reused by the returns endpoints.
- The form request only checks that the reservation exists (`422` on `reservation_id`). Only approved and not picked up yet are rules of `Reserva::pickUp()`.
- The logged-in user is always the `manager` of the loan.
- No update or delete: a loan is history.
- Part of #44 (Resources for every model).
