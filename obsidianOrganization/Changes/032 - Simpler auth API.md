---
commit: (not committed yet)
author: Yuri Moreira
date: 2026-12-10
branch: fix/43-auth
tags: [changelog, api, auth, refactor]
---

# 032 - Simpler auth API

Back to [[TODO]] · Previous: [[031 - Simpler users API]]

## Summary
The auth endpoints (`/login`, `/me`, `/logout`, see [[004 - API base (Sanctum auth)]]) have a simpler controller and commented routes. The behaviour and the JSON contract in `docs/api.md` are unchanged.

## Added
- One-line PT comments above the auth routes in `routes/api.php`.

## Changed
- `AuthController`: no return types or docblocks; the token name uses a plain `if`; `me` and `logout` use `auth()->user()`; one-line PT comments explaining why (same message for unknown user and wrong password, logout only revokes the current token).

## Decisions
- `throttle:login` stays on `/login` (5 attempts/min per login + IP, RNF07).
- Login validation stays inline (`$request->validate`): it is only used here.
- The existing `tests/Feature/Api/AuthTest.php` passes unchanged.
