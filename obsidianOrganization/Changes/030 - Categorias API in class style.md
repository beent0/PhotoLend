---
commit: (not committed yet)
author: Yuri Moreira
date: 2026-12-09
branch: fix/45-categorias-class-style
tags: [changelog, api, categorias, refactor]
---

# 030 - Categorias API in class style

Back to [[TODO]] · Previous: [[029 - Report skeleton]]

## Summary
The categorias endpoints ([[008 - Categorias API]]) are rewritten in the style taught in class (projeto1, `api-alunos`). The behaviour and the JSON contract in `docs/api.md` are unchanged.

## Added
- Nothing new: same endpoints, same responses.

## Changed
- `routes/api.php`: the categorias routes are written by hand, one `Route::get/post/put/patch/delete` line per endpoint with a short PT comment, instead of `Route::apiResource`.
- `CategoriaController`: no return types or docblocks; `?search=` uses a plain `if`; the accent-free sort uses a plain closure; one-line PT comments.

## Decisions
- Form Requests (`StoreCategoriaRequest`, `UpdateCategoriaRequest`) and `CategoriaResource` are kept: the web pages share the requests, and #44 asks for Resources.
- `PUT` and `PATCH` are two separate lines, so `PATCH` with only some fields still works.
- The `api.` route-name prefix stays because the users routes still use `apiResource`; the categorias routes have no names (nothing used them).
- The existing `tests/Feature/Api/CategoriaTest.php` passes unchanged, which shows nothing broke.
