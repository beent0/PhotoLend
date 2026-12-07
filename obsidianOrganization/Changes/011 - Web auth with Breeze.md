---
commit: (not committed yet)
author: Manuel Santos
date: 2026-12-07
branch: feature/24-breeze
tags: [changelog, web, auth]
---

# 011 - Web auth with Breeze

Back to [[TODO]] · Previous: [[010 - Eloquent models]]

## Summary
Laravel Breeze (Blade stack) for the web: register, login, logout, profile and password reset (RF01, issue #24). Adapted to our `users` table (`username`, key `user_id`, `role`) and translated to Portuguese.

## Added
- Breeze scaffolding: `routes/auth.php`, `app/Http/Controllers/Auth/*`, `ProfileController`, views in `resources/views/{auth,layouts,components,profile}`, `dashboard.blade.php`
- `RegisterUserRequest`: Yuri's `StoreUserRequest` rules without `role`
- `lang/pt_PT.json`, `lang/pt_PT/auth.php`, `lang/pt_PT/passwords.php`
- Tests: `tests/Feature/Auth/*`, `tests/Feature/ProfileTest.php` (34 tests)

## Changed from Breeze defaults
- **`username` instead of `name`** in register, profile and navigation.
- **Register always creates a `utilizador`**. The role field does not exist in the request, so it cannot be sent.
- **Same validation as the API** (`StoreUserRequest`/`UpdateUserRequest`): username 3–50 chars, letters/digits/`-`/`_`; email stored lowercased.
- **Login accepts email or username** in one `login` field, like `POST /api/login`. A value with `@` is an email (usernames cannot have `@`). 5 failed tries lock it for a minute.
- **Profile unique rule uses `user_id`**: Breeze used `->id`, which is always null with our primary key.
- **Delete account follows the API rules**: an administrador cannot delete their own account, and nobody with reservations or loans can (`User::canBeDeleted()`), because the FKs cascade. API tokens are deleted with the user.
- **`APP_LOCALE=pt_PT`** in `.env.example`. Only UI strings, `auth` and `passwords` are translated. Validation messages are still in English: see #40.

## Fixed
- **`UserFactory` usernames**: `fake()->userName()` sometimes returns `john.doe`, which breaks our own username rule, so tests that send the username back failed at random. Dots are now replaced with `_`.

## Decisions
- **Tailwind 3 + PostCSS** (what Breeze installs) instead of Laravel 13's Tailwind 4. Breeze views are written for v3. Removed the unused `@tailwindcss/vite`.
- Email verification routes stay, but `User` does not implement `MustVerifyEmail`, so it is not required.

## Next
- #25 layout and navigation by role, #26 welcome page.
- `npm audit` reports `ws` 8.22.1 (high). It was already in `master` before this change; `npm audit fix` updates it.
