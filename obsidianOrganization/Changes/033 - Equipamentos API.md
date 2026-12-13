---
commit: (not committed yet)
author: Yuri Moreira
date: 2026-12-13
branch: feat/46-equipamentos-api
tags: [changelog, api, equipamentos]
---

# 033 - Equipamentos API

Back to [[TODO]] · Previous: [[032 - Simpler auth API]]

## Summary
CRUD for `/api/equipamentos` (RF01, RF03): every logged-in user reads the catalogue and filters it, only the administrador writes. Same pattern as [[030 - Simpler categorias API]].

## Added
- `EquipamentoController`, `EquipamentoResource`, `StoreEquipamentoRequest`, `UpdateEquipamentoRequest` and one explicit route per endpoint.
- `Equipamento::canBeDeleted()` in the model (no reservations and no maintenance), like `Categoria::canBeDeleted()`.
- Filters on the list: `?search=` (brand, model, serial number), `?category_id=`, `?state=`, `?inicio=&fim=`, `?per_page=`.
- `tests/Feature/Api/EquipamentoTest.php` (22 tests) and an Equipamentos section in `docs/api.md`.

## Decisions
- `?inicio=&fim=` returns only the available equipment, using `Equipamento::isAvailable()`. The rule stays in the model. The two dates come together, with `fim` after `inicio`, otherwise `422`.
- The administrador can only set `disponivel` or `inativo`. `emprestado` and `manutencao` come from pickup and maintenance, so the state never disagrees with the loans.
- While the equipment is `emprestado` or `manutencao` its `state` cannot change (`422`); the other fields stay editable.
- A `utilizador` does not see `inativo` equipment (hidden in the list, `404` by id). Gestor and administrador see all.
- `DELETE` with reservations or maintenance returns `409`, so the history stays intact.
- The `categoria` is included in the list and in the detail, loaded with `with('categoria')` to avoid N+1.
- Part of #44 (Resources for every model).
