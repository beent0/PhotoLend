---
commit: (not committed yet)
author: Yuri Moreira
date: 2026-12-13
branch: feat/49-devolucoes-api
tags: [changelog, api, devolucoes]
---

# 036 - Devolucoes API

Back to [[TODO]] · Previous: [[035 - Emprestimos API]]

## Summary
`/api/devolucoes` (RF10): the gestor and the administrador register the return of a loan and list the returns. The controller calls `Emprestimo::registerReturn()`, which frees the equipment or sends it to maintenance if damaged, see [[025 - Register return]].

## Added
- `DevolucaoController`, `StoreDevolucaoRequest` and one explicit route per endpoint.
- `GET /devolucoes` (`?final_state=`, `?per_page=`), `GET /devolucoes/{id}` and `POST /devolucoes` with `{loan_id, final_state, observations}`.
- `tests/Feature/Api/DevolucaoTest.php` (13 tests) and a Devolucoes section in `docs/api.md`.

## Changed
- `DevolucaoResource` now includes the `emprestimo` when the controller loaded it. The loan inside does not repeat its `devolucao`, so there is no loop with `EmprestimoResource`.

## Decisions
- Only the gestor and the administrador access it: the routes are inside `role:gestor,administrador`, with no owner check.
- The `POST` fields use the database names (`loan_id`, `final_state`, `observations`).
- The form request checks the format. The valid final states and the "already returned" rule are in the model and answer `422` on the matching field.
- The only filter is `?final_state=`, so the gestor can see the returns with problems.
- Each return comes with its `emprestimo`, its `reserva`, the `user` and the `equipamentos`, loaded in one go to avoid one query per return.
- No update or delete: a return is history.
- Part of #44 (Resources for every model); with this PR there are Resources for equipamentos, reservas, emprestimos and devolucoes.
