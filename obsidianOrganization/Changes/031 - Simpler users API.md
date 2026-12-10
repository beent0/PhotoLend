---
commit: (not committed yet)
author: Yuri Moreira
date: 2026-12-10
branch: fix/51-users
tags: [changelog, api, users, refactor]
---

# 031 - Simpler users API

Back to [[TODO]] · Previous: [[030 - Simpler categorias API]]

## Summary
The users endpoints ([[009 - Users API]]) have simpler routes and a simpler controller. The behaviour and the JSON contract in `docs/api.md` are unchanged.

## Added
- Nothing new: same endpoints, same responses.

## Changed
- `routes/api.php`: one explicit `Route::get/post/put/patch/delete` line per users endpoint, with a short PT comment, instead of `Route::apiResource`. No API route uses `apiResource` any more.
- `routes/api.php`: the `api.` route-name prefix is removed; no API route has a name now, so it did nothing.
- `UserController`: no return types or docblocks; `?search=` and `?role=` use plain `if` blocks; the role is set with a plain `if`; the own-account checks compare `auth()->user()->user_id`; one-line PT comments.
- Changelog 030 renamed to [[030 - Simpler categorias API]] and reworded.

## Decisions
- `StoreUserRequest`, `UpdateUserRequest` and `UserResource` are kept (shared with the web pages; #44).
- The filters are still validated inline (`$request->validate`), so a bad `?role=` or `?per_page=` stays a `422`.
- Token revocation on a password change, the `409` on self-delete and the `409` from `canBeDeleted()` are unchanged.
- The existing `tests/Feature/Api/UserTest.php` passes unchanged.
