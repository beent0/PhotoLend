---
tags: [todo]
---

# PhotoLend — TODO (start to finish)

Sources: teacher's assignment `Projeto_PW_2026_2027.pdf`, group report `PhotoLend _ JB MS YM.pdf` (RF = functional requirement, RN = business rule, RNF = non-functional requirement).
Change log: [[001 - Project Creation]], [[002 - Migrations from domain model]], [[003 - Fix date columns]], [[004 - API base (Sanctum auth)]], [[005 - Role middleware]], [[006 - CI with GitHub Actions]], [[007 - Auth edge case tests]], [[008 - Categorias API]], [[009 - Users API]], [[010 - Eloquent models]], [[011 - Web auth with Breeze]], [[012 - Eloquent relations]], [[013 - Factories]], [[014 - Seed sample data]], [[015 - Layout and navigation by role]], [[016 - User role guard and defaults]], [[017 - MySQL as default database]], [[018 - Overdue loans scope]], [[019 - Dashboard queries]], [[020 - Availability check]], [[021 - Create reservation]], [[022 - Approve and refuse reservation]], [[023 - Cancel reservation]], [[024 - Pickup creates loan]], [[025 - Register return]], [[026 - Maintenance makes equipment unavailable]], [[027 - Business rules tests]], [[028 - Reject empty and past periods]], [[029 - Report skeleton]], [[030 - Simpler categorias API]], [[031 - Simpler users API]], [[032 - Simpler auth API]], [[033 - Equipamentos API]], [[034 - Reservas API]], [[035 - Emprestimos API]], [[036 - Devolucoes API]], [[037 - Manutencoes API]], [[038 - Report API section]], [[039 - Report API sync]], [[040 - Web pages for every role]], [[041 - Authorization with Gates]], [[042 - Defense end to end resources]], [[043 - Report API decisions]], [[044 - Report TODOs]], [[045 - Final report PDF]], [[046 - Drop Annex A]], [[047 - Seed equipment photos]], [[048 - Landing page redesign]], [[049 - Tests use a fake public disk]], [[050 - Report layout and Portuguese README]]

## Deadlines (2026; assignment PDF says 2025 by mistake)
- P1 — Data layer (migrations, models, relations): 30-10-2026 ✅ delivered
- **P2 — Business logic + Web interface + API: 11-12-2026**
- Individual defense: 18-12-2026

> [!warning] Assignment rule
> "Cada aluno deverá ser responsável pela implementação completa de, pelo menos, um recurso da aplicação, desde a sua estrutura na base de dados até à interface Web e à API, incluindo a implementação dos respetivos métodos CRUD."
> This split is by layer, so nobody owns a resource from DB to Web to API. Confirm with the teacher that it is accepted, or have each person also own one resource end to end.
> Resolved: each person owns one resource end to end (see [[042 - Defense end to end resources]])

## Who does what
| Person | Layer | Owns |
|---|---|---|
| **João Bento** | Database + business logic | Migrations, models, relations, factories, seeders, roles, business rules (RN01–RN07) shared by Web and API |
| **Manuel Santos** | Web interface | Auth screens, layout, Blade views, web controllers, dashboards, Tailwind |
| **Yuri Moreira** | API | REST API CRUD for every resource, API auth, rate limiting, API docs |

Business rules live in models/services (João), so Web (Manuel) and API (Yuri) call the same code and never duplicate it.

## Plan (6 days)
| Day | João (DB) | Manuel (Web) | Yuri (API) |
|---|---|---|---|
| 05-12 / 06-12 | Models, relations, `User` fix | Breeze install, layout, navigation | `php artisan install:api`, route list, Sanctum |
| 07-12 | Factories, seeders, roles | Catalogue + CRUD views (categories, equipment) | CRUD categories, equipment, users |
| 08-12 | Business rules (availability, approve, pickup, return) | Reservation views (user side) | CRUD reservations, loans, returns, maintenance |
| 09-12 | Overdue + dashboard queries | Gestor views + both dashboards | Rate limit, API docs |
| 10-12 | Tests for rules, help others | UI polish, responsive check | API tests |
| 11-12 | **Deliver: code + PDF + contributions** | | |

## Shared / group
- [x] Create Laravel project ([[001 - Project Creation]]) — João
- [x] Push repo to GitHub — João
- [x] Replace default `README.md` — João
- [ ] Add Manuel and Yuri as collaborators on GitHub — João
- [ ] Task board (GitHub Projects / Trello / Jira) with these tasks — **mandatory** — João
- [x] Merge `fix/date-columns` into `master` — João
- [ ] Agree state values (below) before coding — all
  - equipment: `disponivel`, `reservado`, `emprestado`, `manutencao`, `inativo`
  - reservation: `pendente`, `aprovada`, `recusada`, `cancelada`, `levantada`, `concluida`
  - return `final_state`: `bom`, `danificado`, `incompleto`
- [ ] Agree overlap rule `[start, end)`: periods overlap when `a.start < b.end AND b.start < a.end` — all
- [x] A photo for each seeded equipment, with credits (#132) — Yuri ([[047 - Seed equipment photos]])
- [x] Tests no longer delete the real photos in `storage/` (#136) — Yuri ([[049 - Tests use a fake public disk]])

## João — Database + business logic
### Database
- [x] Migrations for all entities ([[002 - Migrations from domain model]]) (RNF02)
- [x] Fix date columns ([[003 - Fix date columns]])
- [x] Switch `.env.example` to MySQL and run `php artisan migrate:fresh` (RNF01) ([[017 - MySQL as default database]])

### Models
- [x] Fix `User`: `$primaryKey = 'user_id'`, fillable `username`/`email`/`password` (`role` guarded, see [[016 - User role guard and defaults]]), password `hashed` cast (RNF08) ([[004 - API base (Sanctum auth)]])
- [x] Models with custom `$table` and `$primaryKey`: `Categoria`, `Equipamento`, `Reserva`, `Emprestimo`, `Devolucao`, `Manutencao` ([[008 - Categorias API]], [[009 - Users API]], [[010 - Eloquent models]])
- [x] Relations: ([[012 - Eloquent relations]])
  - [x] `User` hasMany `Reserva`
  - [x] `Categoria` hasMany `Equipamento`
  - [x] `Reserva` belongsToMany `Equipamento` (pivot `reserva_equipamento`)
  - [x] `Reserva` hasOne `Emprestimo`
  - [x] `Emprestimo` hasOne `Devolucao`, belongsTo `User` as manager
  - [x] `Equipamento` hasMany `Manutencao`
- [x] Role helpers on `User`: `isGestor()`, `isAdmin()` ([[005 - Role middleware]])

### Factories & seeders (RNF02)
- [x] Fix `UserFactory` and `DatabaseSeeder` (`name` → `username`, add `role`) ([[004 - API base (Sanctum auth)]])
- [x] Factories for every model ([[013 - Factories]])
- [x] Seeder: 1 admin, 1 gestor, several utilizadores, categories (câmaras, lentes, iluminação, áudio), equipment, sample reservations/loans/returns/maintenance ([[014 - Seed sample data]])

### Roles (RNF04)
- [x] Role middleware (`role:gestor`, `role:administrador`) used by both web and API routes ([[005 - Role middleware]])
- [x] Authorization with Gates and can: middleware, as in ficha 6 (#125) ([[041 - Authorization with Gates]])

### Business rules (called by Web and API)
- [x] `Equipamento::isAvailable($start, $end)`: no approved reservation (RN01) or maintenance (RN02) overlapping ([[020 - Availability check]])
- [x] Create reservation: end ≥ start (RN03), at least 1 equipment, all available ([[021 - Create reservation]])
- [x] Approve / refuse reservation: re-check RN01 on approve (RF08) ([[022 - Approve and refuse reservation]])
- [x] Cancel reservation if not picked up (RF05) ([[023 - Cancel reservation]])
- [x] Pickup: only `aprovada`, max 1 loan per reservation (RF09, RN04) ([[024 - Pickup creates loan]])
- [x] Return: equipment → `disponivel`, or `manutencao` if `danificado` (RF10, RN05, RN06) ([[025 - Register return]])
- [x] Maintenance makes equipment unavailable in its period (RF11) ([[026 - Maintenance makes equipment unavailable]])
- [x] Overdue scope: `reservas.end_date < now()` and no return (RN07) ([[018 - Overdue loans scope]])
- [x] Dashboard queries: equipment by state, ongoing loans, overdue, reservations per user (RF07, RF12) ([[019 - Dashboard queries]])
- [x] Feature tests for RN01–RN07 ([[027 - Business rules tests]])
- [x] Reject empty and past reservation periods (#88) ([[028 - Reject empty and past periods]])
- [x] Delivery 2 report skeleton in `docs/report/` (#91) ([[029 - Report skeleton]])

## Manuel — Web interface
- [x] Install Laravel Breeze (Blade + Tailwind): register, login, logout (RF01) ([[011 - Web auth with Breeze]])
- [x] Shared layout + navigation that changes by role ([[015 - Layout and navigation by role]])
- [x] Replace default `welcome.blade.php` ([[040 - Web pages for every role]])
- [x] Home page redesign: catalogue photo at the top, categories with photos, black logo everywhere (#134) — Yuri ([[048 - Landing page redesign]])
- [x] Catalogue: list, search by name/brand/category, show state (RF02, RF03) ([[040 - Web pages for every role]])
- [x] Availability check for a date range (RF03) ([[040 - Web pages for every role]])
- [x] Create reservation: choose equipment + dates (RF04) ([[040 - Web pages for every role]])
- [x] My reservations + cancel (RF05) ([[040 - Web pages for every role]])
- [x] My loans and returns history (RF06) ([[040 - Web pages for every role]])
- [x] User dashboard: active reservations, upcoming returns, history (RF07) ([[040 - Web pages for every role]])
- [x] Gestor: all reservations, approve / refuse (RF08) ([[040 - Web pages for every role]])
- [x] Gestor: register pickup (RF09) and return with final state (RF10) ([[040 - Web pages for every role]])
- [x] Gestor: maintenance CRUD (RF11) ([[040 - Web pages for every role]])
- [x] Gestor dashboard: equipment by state, ongoing loans, overdue, reservations per user (RF12) ([[040 - Web pages for every role]])
- [x] Admin: categories CRUD (RF13) ([[040 - Web pages for every role]])
- [x] Admin: equipment CRUD (RF14) ([[040 - Web pages for every role]])
- [x] Admin: users list + change role (RF15) ([[040 - Web pages for every role]])
- [x] Form validation messages shown in the UI ([[040 - Web pages for every role]])
- [x] Responsive check on mobile (RNF03) ([[040 - Web pages for every role]])

## Yuri — API
- [x] `php artisan install:api` (Sanctum + `routes/api.php`) ([[004 - API base (Sanctum auth)]])
- [x] Login endpoint returning a token; all other routes behind `auth:sanctum` + role middleware (RNF04) ([[032 - Simpler auth API]])
- [x] API Resources (JSON format) for every model (one per model in `app/Http/Resources`)
- [x] CRUD `/api/categorias` (admin write) ([[008 - Categorias API]], [[030 - Simpler categorias API]])
- [x] CRUD `/api/equipamentos` (admin write, everyone read, search filters) ([[033 - Equipamentos API]])
- [x] CRUD `/api/reservas` (user own, gestor all) + approve/refuse/cancel ([[034 - Reservas API]])
- [x] CRUD `/api/emprestimos` (gestor) — pickup ([[035 - Emprestimos API]])
- [x] CRUD `/api/devolucoes` (gestor) — return ([[036 - Devolucoes API]])
- [x] CRUD `/api/manutencoes` (gestor) ([[037 - Manutencoes API]])
- [x] `/api/users` (admin) + change role ([[009 - Users API]], [[031 - Simpler users API]])
- [x] Rate limiting: 60 req/min per IP (RNF07)
- [x] API documentation for every endpoint (RNF13) in `docs/api.md`
- [x] Postman collection or feature tests for each endpoint (feature tests in `tests/Feature/Api`)

## Delivery PDF (11-12) — all
- [x] Problem analysis, requirements, domain model, database model — update from P1 report — João ([[044 - Report TODOs]])
- [x] Update domain model diagram: `due_date` removed, dates are `dateTime` — João ([[044 - Report TODOs]])
- [x] Main implementation decisions (date model, overlap rule, roles, business rules in models) — João ([[044 - Report TODOs]])
- [x] Web interface section with screenshots — Manuel ([[045 - Final report PDF]])
- [x] API section + link to docs — Yuri ([[038 - Report API section]])
- [x] API parts of sections 3, 7 and 10 match the code; `docs/api.md` as Annex A — Yuri ([[039 - Report API sync]])
- [x] Every API decision listed in section 9 — Yuri ([[043 - Report API decisions]])
- [x] PDF layout: tables and headings kept with their content, screenshots two per row; README in Portuguese (#138) — João ([[050 - Report layout and Portuguese README]])
- [x] **Contribution of each member** (mandatory) — all ([[044 - Report TODOs]])
- [x] Fix report numbering: RNF14 missing, RF16 not defined (define RF16 = REST API CRUD) ([[044 - Report TODOs]])
- [x] Mark out-of-scope RNFs (see below) ([[044 - Report TODOs]])

## Defense (18-12) — individual
- [x] Each person can demo and explain their own layer ([[042 - Defense end to end resources]])
- [x] Each person can explain the parts they depend on (e.g. Manuel and Yuri explain the business rules they call) ([[042 - Defense end to end resources]])

## Out of scope for P2
Listed in the report but not required by the assignment. State them as future work in the PDF:
- RNF06 HTTPS (deployment)
- RNF09 < 500 ms response time
- RNF10 daily backups
- RNF11 99.9% uptime
- RNF12 full WCAG 2.1 AA (basic labels and contrast only)
- RNF15 50 concurrent users
