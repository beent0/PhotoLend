---
commit: (not committed yet)
author: Yuri Moreira
date: 2026-12-06
branch: feature/api
tags: [changelog, api]
---

# 004 - API base (Sanctum auth)

Back to [[TODO]] · Previous: [[003 - Fix date columns]]

## Summary
API scaffolding with token authentication (Laravel Sanctum) and rate limiting. No resource CRUD yet.

## Added
- `php artisan install:api`: `laravel/sanctum`, `config/sanctum.php`, `routes/api.php`, migration `personal_access_tokens`
- `app/Http/Controllers/Api/AuthController.php`
- `app/Http/Resources/UserResource.php`: JSON shape for a user (`user_id`, `username`, `email`, `role`, `created_at`); never exposes the password
- `tests/Feature/Api/AuthTest.php`: 10 tests

## Endpoints
| Method | URL | Auth | Body | Response |
|---|---|---|---|---|
| POST | `/api/login` | — | `login` (email **or** username), `password`, `device_name?` | `200 {token, token_type, user}` · `422` wrong credentials |
| GET | `/api/me` | Bearer | — | `200 {data: user}` · `401` |
| POST | `/api/logout` | Bearer | — | `204` (revokes the token used) |

Send the token as `Authorization: Bearer <token>` and `Accept: application/json`.

## Rate limiting (RNF07)
- All `/api/*` routes: 60 req/min per IP (`api` limiter in `AppServiceProvider`, applied in `bootstrap/app.php`)
- `/api/login`: also 5 attempts/min per login + IP (`login` limiter), against password guessing

## Changed (needed for auth, overlaps João's "Fix User" task)
- `User`: `$primaryKey = 'user_id'`, fillable `username`/`email`/`password`/`role`, `HasApiTokens` trait
- `UserFactory`: `name` → `username`, adds `role = utilizador`
- `DatabaseSeeder`: `name` → `username`

## Side effect
`install:api` ran `composer update --with-all-dependencies`, so `composer.lock` also moved Laravel 13.40 → 13.45 and Symfony 8.1 → 8.2. Everyone runs `composer install` after merging.

## Still to do (API)
- Role middleware (`role:gestor`, `role:administrador`) — shared with Web, agree with João
- CRUD endpoints for every resource, API docs, endpoint tests
