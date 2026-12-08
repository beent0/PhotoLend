---
commit: (not committed yet)
author: João Bento
date: 2026-12-08
branch: feat/6-user-defaults
tags: [changelog, user, roles, security]
---

# 016 - User role guard and defaults

Back to [[TODO]] · Previous: [[015 - Layout and navigation by role]]

## Summary
`role` is no longer mass assignable on `User`, and a new user gets `utilizador` by default (issue #6).

## Added
- `tests/Feature/UserModelTest.php` (4 tests): key name, hashed password, default role, role ignored in `User::create`.

## Changed
- `User`: `$fillable` (`username`, `email`, `password`) and `$hidden` properties replace the `#[Fillable]` / `#[Hidden]` attributes. `$attributes = ['role' => 'utilizador']` matches the DB default.
- `Api\UserController` store/update apply the role with `forceFill`.
- `RegisteredUserController` no longer sets the role: the default does it.

## Decisions
- **Role out of `$fillable` for security** (issue #6 design): a form or API payload cannot grant itself a role. Only the admin API sets it, with `forceFill`.
- `$fillable` property, as in the projeto1 models, instead of attributes.
- Seeded admin email stays `admin@example.com` (superseded by #12).
- #9 role helpers (`isGestor()`, `isAdmin()`) already existed.

## Next
- Close #9: the role helpers (`hasRole`, `isGestor`, `isAdmin`) already exist on `User`.
