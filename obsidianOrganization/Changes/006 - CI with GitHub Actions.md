---
commit: (not committed yet)
author: Yuri Moreira
date: 2026-12-07
branch: ci/github-actions
tags: [changelog, ci]
---

# 006 - CI with GitHub Actions

Back to [[TODO]] · Previous: [[005 - Role middleware]]

## Summary
Every pull request and every push to `master` runs the tests and the code style check on GitHub, so errors show up on the PR before merging.

## Added
- `.github/workflows/ci.yml` with two jobs that run in parallel:

| Job | Steps |
|---|---|
| **Tests (PHP 8.4)** | checkout → PHP 8.4 → `composer install` (cached) → Node 22 + `npm ci` + `npm run build` → `.env` + `key:generate` → `php artisan test` |
| **Code style (Pint)** | checkout → PHP 8.4 → `composer install` (cached) → `vendor/bin/pint --test` |

- README: CI badge, "Continuous integration" section, workflow step "wait for CI before merging"

## Why each step
- **Frontend build**: the welcome page uses `@vite`; without `public/build/manifest.json` the page test fails.
- **`.env` + `key:generate`**: the app needs `APP_KEY` to encrypt sessions/cookies.
- **No database service**: `phpunit.xml` uses SQLite `:memory:`.
- **Cache keyed by `composer.lock`**: reinstall only when dependencies change.
- **`concurrency`**: a new push to the same branch cancels the older run.
- **`permissions: contents: read`**: the workflow can only read the repo.

## Recommended (repo owner)
GitHub → Settings → Branches → add a rule for `master`: "Require status checks to pass before merging" with `Tests (PHP 8.4)` and `Code style (Pint)`. Then a red PR cannot be merged.
