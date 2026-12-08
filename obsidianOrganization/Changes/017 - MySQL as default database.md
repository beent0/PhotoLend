---
commit: (not committed yet)
author: João Bento
date: 2026-12-08
branch: feat/5-mysql
tags: [changelog, database, mysql, config]
---

# 017 - MySQL as default database

Back to [[TODO]] · Previous: [[016 - User role guard and defaults]]

## Summary
`.env.example` now uses MySQL (RNF01), and every migration, CHECK constraint and seeder was confirmed on MySQL 8.4 (issue #5).

## Changed
- `.env.example`: `DB_CONNECTION=mysql`, host `127.0.0.1`, port `3306`, database `photolend`, user `root`, empty password.
- `README.md`: MySQL is the default; SQLite is the alternative.

## Verified (MySQL 8.4 in Docker)
- `php artisan migrate:fresh --seed`: all 9 migrations and 3 seeders run (7 users, 12 equipamentos, 8 reservas, 4 emprestimos, 2 devolucoes, 2 manutencoes).
- CHECK constraints exist: `chk_reservas_dates` and `chk_manutencoes_dates`.
- `reservas` with `end_date < start_date`: rejected (`Check constraint 'chk_reservas_dates' is violated`).
- `manutencoes` with `end_date < start_date`: rejected. With `end_date` NULL: accepted.
- `migrate:rollback` then `migrate`: works.
- `migrate --force` creates the `photolend` database when it does not exist.
- Test suite unchanged: 162 tests pass (SQLite in memory).

## Decisions
- Tests and CI stay on SQLite in memory (`phpunit.xml`): fast, and no database service in CI. The CHECK constraints are only tested by hand on MySQL.
- Database name `photolend`, as the README already used. projeto1 used `PW2627` with XAMPP; change `DB_SOCKET` in `.env` if you use XAMPP.
