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
- `ManutencaoController`, `StoreManutencaoRequest`, `ManutencaoResource` and one explicit route per endpoint.
- `GET /manutencoes` (`?equipment_id=`, `?per_page=`), `GET /manutencoes/{id}`, `POST /manutencoes` with `{equipment_id, motive, start_date, end_date}` and `POST /manutencoes/{id}/terminar`.
- `tests/Feature/Api/ManutencaoTest.php` (14 tests) and a Manutencoes section in `docs/api.md`.

## Decisions
- Only the gestor and the administrador access it: the routes are inside `role:gestor,administrador`, with no owner check.
- The `POST` fields use the database names. `end_date` is optional: without it the maintenance stays open until `/terminar`.
- The form request checks the format. The rules (end after start, no approved reservation in the period, already ended, not started) are in the model and answer `422` on the matching field.
- Ending is a `POST .../terminar` and not a `PATCH`, like approve and refuse on reservas.
- No update or delete: a maintenance is history.
- Part of #44 (Resources for every model).
