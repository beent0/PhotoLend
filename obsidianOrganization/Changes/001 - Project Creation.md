---
commit: e3701e0
author: JoaoBento
date: 2026-11-04
tags: [changelog]
---

# 001 - Project Creation

Back to [[TODO]] · Next: [[002 - Migrations from domain model]]

## Summary
Fresh Laravel project scaffolded as `PhotoLend`. No custom code yet.

## What was added
- Default Laravel skeleton (60 files): `app/`, `bootstrap/`, `config/`, `public/`, `resources/`, `routes/`, `storage/`, `tests/`
- `app/Models/User.php` (default: `name`, `email`, `password`)
- `database/factories/UserFactory.php`, `database/seeders/DatabaseSeeder.php` (default test user)
- Default migrations: `users`, `cache`, `jobs`
- `routes/web.php`: only `/` returning `welcome` view
- `resources/views/welcome.blade.php`: default Laravel welcome page
- Vite setup: `vite.config.js`, `resources/css/app.css`, `resources/js/app.js`
- `tests/Feature/ExampleTest.php`, `tests/Unit/ExampleTest.php`
- `AGENTS.md` / `CLAUDE.md` (Laravel Boost bootstrap instructions)
