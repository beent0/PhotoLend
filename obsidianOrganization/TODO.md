---
tags: [todo]
---

# PhotoLend — TODO (start to finish)

Source: project report `PhotoLend _ JB MS YM.pdf` (RF = functional requirement, RN = business rule, RNF = non-functional requirement).
Change log: [[001 - Project Creation]], [[002 - Migrations from domain model]], [[003 - Fix date columns]]

## Who does what
| Person | Area | Requirements |
|---|---|---|
| **João Bento** | Foundation + Administrador | Setup, DB, models, seeders, auth, roles, RF01, RF13–RF15, HTTPS, backups |
| **Manuel Santos** | Utilizador + UI | RF02–RF07, RN01–RN03, layout, responsive, WCAG |
| **Yuri Moreira** | Gestor + API | RF08–RF12, RN04–RN07, REST API, rate limit, API docs, performance |

## Work order
1. **João** finishes Phases 1–4 first: everyone else depends on models, seeders and roles.
2. While João works on those: **Manuel** builds the shared layout (Phase 9), **Yuri** designs the API endpoints and docs (Phase 8).
3. After Phase 4 is merged, all three work on their features in parallel (Phases 5, 6, 7).
4. **Manuel** owns the availability check (RN01/RN02). **Yuri** reuses it when approving reservations, so agree on its interface early.
5. Everyone writes tests for their own features. Everyone updates the report at the end.

Git rule: one branch per task (`feature/<name>`), pull request into `main`, another member reviews. Each person commits their own work (RNF05).

## Phase 0 — Setup
- [x] Create Laravel project ([[001 - Project Creation]]) — João
- [ ] Push repo to GitHub, add all 3 members (RNF05) — João
- [ ] Set up task board (Jira/Trello/GitHub Projects) with these tasks (RNF05) — João
- [ ] Configure MySQL in `.env` / `.env.example` (RNF01) — João
- [x] Replace default `README.md` with project setup instructions — João

## Phase 1 — Database (João)
- [x] Migrations for all entities ([[002 - Migrations from domain model]]) (RNF02)
- [ ] Decide equipment states list: `disponivel`, `reservado`, `emprestado`, `manutencao`, `inativo` (RF03) — whole group agrees
- [ ] Decide reservation states list: `pendente`, `aprovada`, `recusada`, `cancelada`, `levantada`, `concluida` — whole group agrees
- [ ] Decide return `final_state` values: `bom`, `danificado`, `incompleto` (RF10) — whole group agrees
- [ ] Review `cascadeOnDelete()` on loans/returns: deleting a user or equipment wipes history
- [x] Fix date columns ([[003 - Fix date columns]])
- [ ] Agree overlap rule `[start, end)` for RN01/RN02 — Manuel + Yuri
- [ ] Update report diagram: remove `due_date` from Empréstimos — João
- [ ] Run `php artisan migrate:fresh` on MySQL to confirm schema works

## Phase 2 — Models (João)
- [ ] Fix `User`: `$primaryKey = 'user_id'`, fillable `username`/`role`, password `hashed` cast (RNF08)
- [ ] Models with custom `$table` and `$primaryKey`: `Categoria`, `Equipamento`, `Reserva`, `Emprestimo`, `Devolucao`, `Manutencao`
- [ ] Relations:
  - [ ] `User` hasMany `Reserva`
  - [ ] `Categoria` hasMany `Equipamento`
  - [ ] `Reserva` belongsToMany `Equipamento` (pivot `reserva_equipamento`)
  - [ ] `Reserva` hasOne `Emprestimo`
  - [ ] `Emprestimo` hasOne `Devolucao`, belongsTo `User` as manager
  - [ ] `Equipamento` hasMany `Manutencao`
- [ ] Role helpers on `User` (`isGestor()`, `isAdmin()`)

## Phase 3 — Factories & Seeders (João) (RNF02)
- [ ] Fix `UserFactory` and `DatabaseSeeder` (`name` → `username`, add `role`)
- [ ] Factories for every model
- [ ] Seeder: 1 admin, 1+ gestor, several utilizadores, categories (câmaras, lentes, iluminação, áudio), equipment, sample reservations/loans/returns/maintenance

## Phase 4 — Authentication & access control (João)
- [ ] Register / login / logout (RF01) — e.g. Laravel Breeze
- [ ] Role middleware or Gates/Policies: utilizador < gestor < administrador (RNF04)
- [ ] Protect every route by role (RNF04)

## Phase 5 — Utilizador features (Manuel)
- [ ] Equipment catalogue with search by name, brand, category (RF02)
- [ ] Show equipment state + availability check for a date range (RF03)
- [ ] Availability check shared with Yuri (RN01, RN02)
- [ ] Create reservation with 1+ equipment and start/end date (RF04)
  - [ ] Validate end date ≥ start date (RN03)
  - [ ] Block overlap with approved reservations (RN01)
  - [ ] Block overlap with maintenance periods (RN02)
- [ ] My reservations list + cancel if not yet picked up (RF05)
- [ ] My loans and returns history (RF06)
- [ ] User dashboard: active reservations, upcoming returns, history (RF07)

## Phase 6 — Gestor features (Yuri)
- [ ] List all reservations, approve / refuse (RF08) — re-check RN01 on approval with Manuel's availability check
- [ ] Register pickup of approved reservation → creates loan (RF09, RN04)
- [ ] Register return with date and final state (RF10, RN05)
  - [ ] Equipment back to `disponivel`, or `manutencao` if `danificado` (RN06)
- [ ] Register maintenance periods for equipment (RF11)
- [ ] Management dashboard: equipment by state, ongoing loans, overdue loans (RF12, RN07)

## Phase 7 — Administrador features (João)
- [ ] CRUD categories (RF13)
- [ ] CRUD equipment (RF14)
- [ ] Manage users and assign roles (RF15)

## Phase 8 — REST API (Yuri)
- [ ] Define RF16 (referenced in RNF13, missing from report) and its API routes for CRUD operations
- [ ] Rate limiting 60 req/min per IP (RNF07)
- [ ] API documentation for all CRUD operations (RNF13)

## Phase 9 — UI (Manuel)
- [ ] Shared Blade layout + navigation per role (start early, others use it)
- [ ] Responsive, consistent design (RNF03)
- [ ] WCAG 2.1 AA: labels, contrast, screen reader support (RNF12)
- [ ] Replace default `welcome.blade.php`

## Phase 10 — Non-functional / deployment
- [ ] Force HTTPS (RNF06) — João
- [ ] Daily automated MySQL backups (RNF10) — João
- [ ] Response time < 500 ms: eager loading, indexes (RNF09) — Yuri
- [ ] Support 50 concurrent users — simple load test (RNF15) — Yuri
- [ ] Uptime 99.9% during working hours — describe hosting plan (RNF11) — João
- [ ] Fix report numbering: RNF14 missing, RF16 not defined — Manuel

## Phase 11 — Testing & delivery
- [ ] Feature tests for RN01–RN03 and utilizador features — Manuel
- [ ] Feature tests for RN04–RN07 and gestor features — Yuri
- [ ] Feature tests for role access (RNF04) and admin CRUD — João
- [ ] Remove example tests — João
- [ ] Update report with final implementation — all
- [ ] Final presentation / delivery — all
