---
commit: (not committed yet)
author: Yuri Moreira
date: 2026-12-07
branch: feature/categorias-api
tags: [changelog, api, categorias]
---

# 008 - Categorias API

Back to [[TODO]] · Previous: [[007 - Auth edge case tests]]

## Summary
First resource end to end, API part (RF13). Web pages come after Breeze. Reference: `docs/api.md`.

## Added
- `app/Models/Categoria.php` (`categorias`, key `category_id`, `hasMany` equipamentos, `canBeDeleted()`)
- `app/Models/Equipamento.php`: **minimal** (table, key, `belongsTo` categoria) — João: extend it, don't recreate it
- Factories `CategoriaFactory`, `EquipamentoFactory`; `CategoriaSeeder` (Câmaras, Lentes, Iluminação, Áudio)
- Demo users in `DatabaseSeeder`: `testuser`, `gestor`, `admin` (password `password`)
- `StoreCategoriaRequest`, `UpdateCategoriaRequest` (shared by API and web), `app/Rules/ValidUtf8.php`
- `CategoriaResource`, `Api\CategoriaController`, routes in `routes/api.php` (names prefixed `api.`)
- `tests/Feature/Api/CategoriaTest.php` (17 tests)
- `docs/api.md`

## Endpoints
| Method | URL | Who | Success | Errors |
|---|---|---|---|---|
| GET | `/api/categorias?search=` | authenticated | 200 | 401 |
| GET | `/api/categorias/{id}` | authenticated | 200 | 401, 404 |
| POST | `/api/categorias` | administrador | 201 | 401, 403, 422 |
| PUT/PATCH | `/api/categorias/{id}` | administrador | 200 | 401, 403, 404, 422 |
| DELETE | `/api/categorias/{id}` | administrador | 204 | 401, 403, 404, 409 |

## Decisions
- **Delete blocked when the category has equipment (409).** The FK `equipamentos.category_id` cascades, so a delete would remove the equipment and their reservations. The rule is `Categoria::canBeDeleted()`, reused by the web later. DB unchanged.
- **Validation in Form Requests**, so API and web validate the same way.
- **Sorted in PHP ignoring accents**: SQLite put "Áudio" after "Z" (found in the live demo).
- **Text must be UTF-8 (422 otherwise)**: a Windows terminal sent Windows-1252, SQLite stored it and the whole list returned 500 for everyone (found in the live demo).
- **No pagination**: a handful of categories.

## Next
- Web admin pages for categorias, once Breeze (Manuel) is in.
