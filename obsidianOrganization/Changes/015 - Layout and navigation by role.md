---
commit: (not committed yet)
author: Manuel Santos
date: 2026-12-07
branch: feature/25-layout
tags: [changelog, web, layout, roles]
---

# 015 - Layout and navigation by role

Back to [[TODO]] · Previous: [[014 - Seed sample data]]

## Summary
One layout for every logged-in page, with a menu that changes with the user's role (RNF04, issue #25). Every route the web app will have now exists with its final name and role middleware. Pages not built yet show "em construção".

## Added
- `App\View\Navigation::for($user)`: the menu as data. Everyone gets Painel, Catálogo, Minhas reservas, Histórico. Gestor and administrador also get **Gestão**. Only the administrador gets **Administração**.
- Routes in `routes/web.php`, each with the issue that will replace its placeholder:
  - everyone: `catalogo.index` (#27, #28), `reservas.index` (#29, #30), `historico.index` (#31)
  - `role:gestor,administrador`, prefix `/gestao`: `gestao.painel` (#36), `gestao.reservas.index` (#33), `gestao.emprestimos.index` (#34), `gestao.manutencoes.index` (#35)
  - `role:administrador`, prefix `/admin`: `admin.categorias.index` (#37), `admin.equipamentos.index` (#38), `admin.utilizadores.index` (#39)
- `resources/views/em-construcao.blade.php`: placeholder page.
- `<x-flash-messages />` in the layout: shows `session('success')` and `session('error')`. Controllers only need `->with('success', '...')`.
- `resources/views/errors/403.blade.php`: "Sem acesso" page in Portuguese. Logged-in users keep their menu and get a link back to the panel.
- `tests/Feature/NavigationTest.php` (13 tests).

## Changed
- **Layout**: page title (`<x-app-layout title="Catálogo">` gives `Catálogo · PhotoLend`), skip link to the content, `<main id="conteudo">`, footer.
- **Navigation**: Gestão and Administração are dropdowns on desktop and titled sections on mobile. The current page has `aria-current="page"`. The user menu shows the username and role.
- **Breakpoint `lg`** instead of `sm`: with the gestor/admin links the bar does not fit on a tablet, so tablets get the mobile menu.
- **Logo**: camera icon instead of the Laravel logo.
- `APP_NAME=PhotoLend` in `.env.example`.

## Decisions
- **Route names and role groups are final.** Whoever builds a page replaces its `Route::view` with the controller and keeps the name, so the menu and tests keep working.
- **`role:gestor,administrador` for Gestão.** `EnsureUserHasRole` checks the exact list, so the administrador must be listed too.
- **Gestor/admin pages live under `/gestao` and `/admin`**, so `reservas.*` (the user's own) and `gestao.reservas.*` (all reservations) never mark each other as active.
- New pages write Portuguese text directly; `lang/pt_PT.json` is only for Breeze strings.

## Next
- #26 welcome page, then the pages behind each placeholder.
