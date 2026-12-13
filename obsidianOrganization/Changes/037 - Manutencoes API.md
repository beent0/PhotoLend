---
commit: (not committed yet)
author: Yuri Moreira
date: 2026-12-13
branch: feat/50-manutencoes-api
tags: [changelog, api, manutencoes]
---

# 037 - Manutencoes API

Back to [[TODO]] · Previous: [[036 - Devolucoes API]]

## Summary
`/api/manutencoes` (RF11): the gestor and the administrador schedule maintenance, list it and end it. The controller calls `Equipamento::startMaintenance()` and `Manutencao::finish()`, see [[026 - Maintenance makes equipment unavailable]].

## Added
- `ManutencaoController`, `StoreManutencaoRequest`, `UpdateManutencaoRequest`, `ManutencaoResource` and one explicit route per endpoint.
- `GET /manutencoes` (`?equipment_id=`, `?per_page=`), `GET /manutencoes/{id}`, `POST /manutencoes` with `{equipment_id, motive, start_date, end_date}` and `POST /manutencoes/{id}/terminar`, `PATCH /manutencoes/{id}` and `DELETE /manutencoes/{id}`.
- `tests/Feature/Api/ManutencaoTest.php` (22 tests) and a Manutencoes section in `docs/api.md`.

## Decisions
- Only the gestor and the administrador access it: the routes are inside `role:gestor,administrador`, with no owner check.
- The `POST` fields use the database names. `end_date` is optional: without it the maintenance stays open until `/terminar`.
- The form request checks the format. The rules (end after start, no approved reservation in the period, already ended, not started) are in the model and answer `422` on the matching field.
- Ending is a `POST .../terminar` and not a `PATCH`, like approve and refuse on reservas.
- Not every resource needs all the CRUD verbs, only the changes that make sense. Here the motive can be corrected and the end can move (the repair takes longer), so there is a `PATCH` with only those two fields. The equipment and the start never change because they would rewrite the past.
- `PATCH` follows the same rules as scheduling: end after the start, no approved reservation in the longer period, not already ended. The end must be in the future; to end now there is `/terminar`, which also frees the equipment. The rules are in `Manutencao::updateDetails()`.
- `DELETE` only for a maintenance that has not started (scheduled by mistake). After that it is history: `409`, like `equipamentos`. The rule is in `Manutencao::canBeDeleted()`.
- No `PUT`: only two fields change.
- Part of #44 (Resources for every model).
