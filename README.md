# PhotoLend

[![CI](https://github.com/beent0/PhotoLend/actions/workflows/ci.yml/badge.svg)](https://github.com/beent0/PhotoLend/actions/workflows/ci.yml)

Web app for lending photography and video equipment within an institution: catalogue, reservations, loans, returns and maintenance.

Programação Web project, Universidade dos Açores. Authors: Manuel Santos, Yuri Moreira, João Bento.

## Stack
- PHP 8.3+, Laravel 13, Eloquent
- MySQL 8 (SQLite also works)
- Blade + Vite

## Setup
Requires PHP 8.3+, Composer, Node.js/npm and a running MySQL server.

```sh
git clone https://github.com/beent0/PhotoLend.git
cd PhotoLend
composer setup
```

`composer setup` installs dependencies, creates `.env` from `.env.example`, generates the app key, runs the migrations and builds the frontend.

### Database
`.env.example` uses MySQL:

```ini
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=photolend
DB_USERNAME=root
DB_PASSWORD=
```

Change the credentials in `.env` if yours differ. `migrate --force` creates the `photolend` database if it does not exist. Then run `php artisan migrate:fresh --seed` for the sample data.

To use SQLite instead, set `DB_CONNECTION=sqlite` and remove the other `DB_` lines. The date CHECK constraints (RN03) are only added on MySQL.

## Development
```sh
composer dev    # server, queue, logs and Vite together
composer test   # run the test suite
```

## Database
Tables follow the domain model in the project report:
`users`, `categorias`, `equipamentos`, `reservas`, `reserva_equipamento`, `emprestimos`, `devolucoes`, `manutencoes`.

User roles (`users.role`): `utilizador`, `gestor`, `administrador`.

## Project organisation
- `obsidianOrganization/TODO.md`: task list, split between the 3 members
- `obsidianOrganization/Changes/`: one note per change to the code

## Continuous integration
GitHub Actions (`.github/workflows/ci.yml`) runs on every pull request and on every push to `master`:
- **Tests**: PHP 8.4, `composer install`, `npm run build`, `php artisan test` (SQLite in memory)
- **Code style**: `vendor/bin/pint --test`

A red check on the PR means something is broken: fix it before merging. Run the same checks locally with `composer test` and `vendor/bin/pint --test` (or `vendor/bin/pint` to fix the style).

## Workflow
1. Create a branch per task: `git switch -c feature/<name>`
2. Commit your own work, so each member's contribution is visible
3. Open a pull request into `master`; another member reviews it
4. Wait for the CI checks (tests + Pint) to pass before merging
5. Add a note in `obsidianOrganization/Changes/` and tick the task in `TODO.md`
