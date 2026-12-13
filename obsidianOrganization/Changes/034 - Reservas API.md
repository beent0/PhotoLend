---
commit: (not committed yet)
author: Yuri Moreira
date: 2026-12-13
branch: feat/47-reservas-api
tags: [changelog, api, reservas]
---

# 034 - Reservas API

Back to [[TODO]] · Previous: [[033 - Equipamentos API]]

## Summary
`/api/reservas` (RF04-RF08): a user books and cancels their own reservations, the gestor and the administrador see all of them and approve or refuse the pending ones. The controller only calls the existing model methods (`Reserva::book`, `approve`, `refuse`, `cancel`) and translates the result to HTTP, see [[021 - Create reservation]], [[022 - Approve and refuse reservation]] and [[023 - Cancel reservation]].

## Added
- `ReservaController`, `ReservaResource`, `StoreReservaRequest` and one explicit route per endpoint.
- `GET /reservas` (own reservations, or all for gestor and administrador; `?state=`, `?per_page=`), `GET /reservas/{id}`, `POST /reservas`, `POST /reservas/{id}/aprovar`, `POST /reservas/{id}/recusar` and `DELETE /reservas/{id}`.
- `tests/Feature/Api/ReservaTest.php` (26 tests) and a Reservas section in `docs/api.md`.

## Decisions
- The `POST` fields use the database and model names (`equipamentos`, `start_date`, `end_date`, `observations`), so the errors from `Reserva::book()` come on the field the client sent.
- The form request only checks the format. Dates, existing equipment and availability stay in the model and answer `422`.
- The reservation always belongs to the logged-in user and starts `pendente`; `user_id` and `state` sent by the client are ignored.
- The owner, the gestor and the administrador can see and cancel a reservation. Anyone else gets `403`.
- `DELETE` cancels: the row stays with `state` `cancelada` and the response is `200` with the reservation, like `aprovar` and `recusar`.
- Each reservation comes with its `user` and `equipamentos`, loaded with `with(...)` to avoid one query per reservation. The gestor cannot use `/users`, so this is how they see who booked.
- No `PUT` or `PATCH`: to change a reservation, cancel it and book again.
- Part of #44 (Resources for every model).
