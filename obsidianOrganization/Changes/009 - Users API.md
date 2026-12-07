---
commit: (not committed yet)
author: Yuri Moreira
date: 2026-12-07
branch: feature/users-api
tags: [changelog, api, users]
---

# 009 - Users API

Back to [[TODO]] · Previous: [[008 - Categorias API]]

## Summary
User management for the administrador (RF15): list, search, create, edit, change role, reset password, delete. API only; web pages come after Breeze. Reference: `docs/api.md`.

## Added
- `StoreUserRequest`, `UpdateUserRequest` (shared by API and web)
- `Api\UserController`, route `apiResource('users')` behind `role:administrador`
- `User::canBeDeleted()`
- `tests/Feature/Api/UserTest.php` (47 tests)
- "Users (RF15)" section in `docs/api.md`

## Endpoints
| Method | URL | Who | Success | Errors |
|---|---|---|---|---|
| GET | `/api/users?search=&role=&per_page=&page=` | administrador | 200 | 401, 403, 422 |
| GET | `/api/users/{id}` | administrador | 200 | 401, 403, 404 |
| POST | `/api/users` | administrador | 201 | 401, 403, 422 |
| PUT/PATCH | `/api/users/{id}` | administrador | 200 | 401, 403, 404, 422 |
| DELETE | `/api/users/{id}` | administrador | 204 | 401, 403, 404, 409 |

## Decisions
- **Admins can't demote or delete themselves** (422 on `role` / 409). Only admins reach these routes, so at least one administrador always remains.
- **Delete blocked when the user has reservations or registered loans (409).** `reservas.user_id` and `emprestimos.manager_id` cascade, so a delete would erase history. `User::canBeDeleted()` uses the query builder until João's `Reserva`/`Emprestimo` models exist; then switch to relations. DB unchanged.
- **New password → all the user's tokens revoked** (except the current one when admins change their own). Deleting a user deletes their tokens (`personal_access_tokens` is polymorphic, no FK).
- **Username: ASCII letters, digits, `-`, `_`**: never contains `@`, so login by email or username stays unambiguous.
- **Email lowercased before validation**: SQLite's unique index is case-sensitive, MySQL's isn't; lowercasing gives the same result on both.
- **Paginated** (15, max 100): unlike categorias, the user list grows.

## Next
- Web admin pages for users (list + change role), once Breeze (Manuel) is in.
- João: when `Reserva`/`Emprestimo` exist, replace the query builder in `User::canBeDeleted()` with relations.
