---
commit: (not committed yet)
author: Manuel Santos
date: 2026-12-14
branch: feature/web-restante
tags: [changelog, web]
---

# 040 - Web pages for every role

Back to [[TODO]] · Previous: [[039 - Report API sync]]

## Summary
Every Web page behind the menu from [[015 - Layout and navigation by role]] now exists (issues #26 to #41). The pages call the business rules in the models ([[021 - Create reservation]] to [[026 - Maintenance makes equipment unavailable]]); none of the rules is written again in the Web layer.

## Added
- **Home page** (#26): `welcome.blade.php` in Portuguese: what PhotoLend is, the 4 steps (choose, reserve, pick up, return), who it is for. Logged-in users get "Ir para o painel".
- **Utilizador** (`app/Http/Controllers/Web`):
  - `CatalogoController` (#27, #28): `/catalogo` with search (brand, model, serial number, category name), category and state filters, and an optional period that keeps only `Equipamento::isAvailable()`. `/catalogo/{equipamento}` shows the details, checks one period and says why it is not free (approved reservation / unreturned loan, maintenance, inactive), and lists the periods already taken.
  - `ReservaController` (#29, #30): `/reservas/criar` (equipment as checkboxes by category, dates as `datetime-local`, observations; can come pre-filled from the catalogue), `POST /reservas` → `Reserva::book()`, `/reservas` with state filter, `DELETE /reservas/{reserva}` → `Reserva::cancel()` (owner only, 403 otherwise).
  - `HistoricoController` (#31): loans of the user with pickup, due date (`reservas.end_date`), return date, final state and situation (em curso, em atraso, devolvido, devolvido com atraso).
  - `DashboardController` (#32): counters, upcoming returns (overdue first and in red), active reservations (`Reserva::active()`), last 5 returns.
- **Gestor and administrador** (`Web\Gestao`):
  - `ReservaController` (#33): all reservations, tabs per state with counts (pending by default), search by user, approve (`approve()`) and refuse (`refuse()`). Warns when a pending period already started or ended.
  - `EmprestimoController` (#34): approved and not picked up (`pickUp()`), loans to return with a return form each (`registerReturn()`, final state + observations), last 10 returns. Asks for confirmation when picking up before the start or after the end.
  - `ManutencaoController` (#35): list (em curso, agendadas, terminadas, todas), create (`startMaintenance()`), edit motive and end (`updateDetails()`), finish (`finish()`), delete only if not started (`canBeDeleted()`).
  - `PainelController` (#36): pending and to-pick-up counters, equipment per state (`countByState()`, all 4 states), overdue loans (`Emprestimo::overdue()`), loans in course (`ongoing()`), top 10 users by reservations (`withCount('reservas')`).
- **Administrador** (`Web\Admin`):
  - `CategoriaController` (#37) and `EquipamentoController` (#38): list, create, edit, delete with the API's form requests (`Store*Request`, `Update*Request`). Delete is refused when `canBeDeleted()` is false.
  - `UtilizadorController` (#39): list with search and role filter, role change with `UpdateUserRequest` (only `role` is used; the admin cannot demote themself).
- **Portuguese validation** (#40): `lang/pt_PT/validation.php` (messages, field names, custom messages such as "Selecione pelo menos um equipamento."), `lang/pt_PT/pagination.php` and the pagination strings in `lang/pt_PT.json`.
- **Live search in the catalogue**: results update while typing (300 ms pause) or when a filter changes, without reloading (`resources/js/filtros-ao-vivo.js`, Alpine). The controller sends back only the `resultados` Blade fragment for Ajax requests, and a period error comes back as 422 JSON and is shown under the field. Each filter has its own "x" (`x-botao-limpar`) and "Limpar tudo" clears all of them. The URL follows the filters, so the page can be reloaded or shared. Without JavaScript the form still works with the "Pesquisar" button.
- **"Nova reserva" goes to the catalogue** (Painel and Minhas reservas): the reservation starts from the catalogue (search, availability, then "Reservar"), so the equipment list is not repeated. `/reservas/criar` stays as the form the catalogue opens, already filled in.
- **New reservation shows only the chosen equipment**: `/reservas/criar` lists the equipment that came from the catalogue, each with "Remover", and "Adicionar equipamento" goes back to the catalogue (with the period, so only free equipment shows). In the catalogue, a banner says a reservation is being made, the chosen equipment shows "Na reserva" and the others "Adicionar". The selection travels as `equipamentos[]` in the URL (`App\View\SelecaoReserva`); the observations wait in `sessionStorage` (`resources/js/nova-reserva.js`), not in the URL.
- **Our own confirmation dialog** instead of the browser's `confirm()`: a form with `data-confirmar` (set by `x-botao-acao confirmar="..."`) opens `x-confirmacao`, in the layout, with "Voltar" and the action (red for `estilo="perigo"`). Focus starts on "Voltar", Escape or a click outside closes it, Tab stays inside, and the focus goes back to the button. Logic in `resources/js/confirmacao.js` (Alpine store). Used for cancel, refuse, delete, finish maintenance and late or early pickups.
- **End dates cannot be picked before the start**: every end date input has a `min`, so the browser calendar greys out earlier dates. With `data-depois-de="<start id>"` the min follows the start, one minute later (`resources/js/limitar-datas.js`): catalogue, equipment page, new reservation and new maintenance. Fixed mins from the server: a reservation cannot start in the past, and a maintenance end must be after its start and in the future (edit). The server still validates the same rules.
- **Only the utilizador reserves**: gestor and administrador do not borrow equipment, they approve or refuse reservations and register pickups and returns. So "Minhas reservas", "Histórico" and the reservation routes (`role:utilizador`, 403 otherwise) are only for the utilizador; for gestor and administrador the menu "Painel" and `/dashboard` go to the management Painel (`gestao.painel`, no longer repeated in the Gestão dropdown), and the catalogue has no «Reservar»/«Adicionar» buttons (`podeReservar`). They still browse it and check availability.
- **Live filters on every list**: the admin Equipamentos and Utilizadores lists and the gestão Reservas search work like the catalogue (`filtrosAoVivo`, `fragmentIf(..., 'resultados')`): no Filtrar/Pesquisar button (only in `<noscript>`), an «x» in each filled field and «Limpar tudo». The reservation state tabs come back with the results, so they keep the search.
- **Toasts for success**: `->with('success', ...)` is now a toast in the bottom right corner (`x-toasts`, Alpine store `toasts`), closing on its own after 6 s, paused while hovered or focused, with a close button; it only confirms what the user just did. `->with('error', ...)` stays a red banner at the top (`role="alert"`) because the action did not happen and the user must read why. Without JavaScript the success message is a banner too.
- **Equipment photos**: new table `equipamento_imagens` (additive migration `2026_12_14_000000`, model `EquipamentoImagem`, `Equipamento::imagens()` in display order and `capa()`). The admin form adds PNG/JPEG photos (up to 2 MB each, PHP's default `upload_max_filesize`; at most 10), orders them with arrows or drag and drop, and removes them (`resources/js/imagens-equipamento.js`, `App\Services\ImagensEquipamento`). The order goes as `ordem[]` (`e:<id>` saved, `n:<index>` new); `com_ordem` is only sent by the JavaScript form, so without JavaScript new photos just go after the saved ones. The first photo is the cover in the catalogue card, the admin list and the new reservation; the equipment page has a gallery. Files are on the public disk (`php artisan storage:link`) and go away with the photo or the equipment. A form over `post_max_size` comes back with a message instead of an error page.
- **Equipment managed from the catalogue**: the admin Equipamentos list page is gone (route `admin.equipamentos.index`, its view and menu item), so the catalogue is the only list. For the administrador it has «Novo equipamento» at the top and «Editar»/«Apagar» on the right of each card (`podeGerir`), and «Editar» on the equipment page. Saving, deleting and cancelling go back to the catalogue; the category count links to the catalogue filtered by category. The «Manutenção» shortcut that was on that list is now only in Gestão → Manutenções.
- **Shared view pieces**: `App\View\Estado` (Portuguese label and colour of each state value, loan and maintenance situation) and Blade components `x-estado`, `x-data-hora`, `x-tabela`, `x-cartao`, `x-pagina`, `x-select`, `x-textarea`, `x-botao-link`, `x-botao-acao`, `x-nomes-equipamentos`, `x-vazio`.
- **Tests** (`tests/Feature/Web`, 46 tests): every page and action per role, the business-rule errors shown in the forms, 403 for the wrong role, Portuguese messages.

## Changed
- `routes/web.php`: the "em construção" placeholders are replaced by the controllers. Route names did not change. `resources/views/em-construcao.blade.php` is deleted.
- `Route::resourceVerbs` in `AppServiceProvider`: `/criar` and `/editar` instead of `/create` and `/edit`.
- `tailwind.config.js`: `darkMode: 'class'`, so Laravel's pagination does not turn dark when the OS is in dark mode.

## Decisions
- **Rules stay in the models.** Forms let the `ValidationException` from the model go back to the form with the message next to the field. One-click actions (approve, cancel, finish...) use `WebController::executar()`, which turns it into a red flash message.
- **Same validation as the API**: the admin pages use Yuri's form requests, so both layers accept the same data.
- **Exception: equipment state.** "Cannot change the state while `emprestado` or `manutencao`" lives in the API controller, not in the model, so `Admin\EquipamentoController::update()` repeats it. The form hides the state field in that case.
- **Dates**: shown as `dd/mm/aaaa hh:mm` in the app timezone (Atlantic/Azores). Inputs are `datetime-local` (minute precision). A loan is overdue when `reservas.end_date < now()` and there is no return, as in `scopeOverdue()`.
- **Mobile** (#41): no horizontal scroll on the page at 375 px; wide tables scroll inside their card.

## Next
- With João: `pickUp()` and `approve()` do not look at the dates (a pending reservation can be approved after its period ended; an approved one can be picked up before it starts or after it ended). The Web only warns.
- With João: an unreturned loan blocks the equipment for every future period, even when it is not late yet (`hasApprovedReservationBetween()`).
- With Yuri: the API now answers validation errors in Portuguese; the English example in `docs/api.md` (Validation errors) is out of date.
- Report: section 8 (Web) and the screenshots.
