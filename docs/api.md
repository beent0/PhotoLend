# PhotoLend API

REST API for PhotoLend (RNF13). JSON in, JSON out.

- Base URL: `http://localhost:8000/api` (`php artisan serve`)
- Send `Accept: application/json` on every request
- Send text as UTF-8 (JSON bodies are UTF-8 by default)
- Rate limit: 60 requests/min per IP on every route; `/login` also 5 attempts/min per login + IP. Over the limit: `429` with `Retry-After`

## Authentication
Log in to get a token, then send it on every other request:

```
Authorization: Bearer <token>
```

Demo accounts (`php artisan migrate:fresh --seed`), password `password` for all:

| Username | Role |
|---|---|
| `testuser` | utilizador |
| `gestor` | gestor |
| `admin` | administrador |

## Status codes
| Code | Meaning |
|---|---|
| `200` | OK |
| `201` | Created |
| `204` | Done, no body |
| `401` | No token or invalid token: `{"message":"Unauthenticated."}` |
| `403` | Logged in, wrong role: `{"message":"Não tem permissão para aceder a este recurso."}` |
| `404` | Resource not found |
| `409` | Conflict with the current state (e.g. deleting a category that has equipment, or a user with reservations) |
| `422` | Validation failed: `{"message": "...", "errors": {"field": ["..."]}}` |
| `429` | Too many requests |

---

## Auth

### `POST /login`
Public. Body: `login` (email **or** username), `password`, `device_name` (optional, names the token).

```json
200
{"token":"1|TiMb0bVj2zGGkXIWuwrbcQ5leAlpxp8RGH5MtcLHa555c046","token_type":"Bearer",
 "user":{"user_id":1,"username":"testuser","email":"test@example.com","role":"utilizador","created_at":"2026-12-06T23:34:00.000000Z"}}
```
Wrong credentials: `422` `{"message":"Credenciais inválidas.","errors":{"login":["Credenciais inválidas."]}}`

### `GET /me`
Any authenticated user. Returns the user that owns the token.

```json
200
{"data":{"user_id":1,"username":"testuser","email":"test@example.com","role":"utilizador","created_at":"2026-12-06T23:34:00.000000Z"}}
```

### `POST /logout`
Any authenticated user. Revokes only the token used in this request. `204`.

---

## Categorias (RF13)

| Method | URL | Who | Success | Errors |
|---|---|---|---|---|
| GET | `/categorias` | any authenticated user | `200` | `401` |
| GET | `/categorias/{id}` | any authenticated user | `200` | `401`, `404` |
| POST | `/categorias` | administrador | `201` | `401`, `403`, `422` |
| PUT / PATCH | `/categorias/{id}` | administrador | `200` | `401`, `403`, `404`, `422` |
| DELETE | `/categorias/{id}` | administrador | `204` | `401`, `403`, `404`, `409` |

### Fields
| Field | Rules |
|---|---|
| `category_name` | required, text, max 100, unique |
| `description` | optional, text, max 1000 |

Text must be valid UTF-8, otherwise `422`.

### `GET /categorias`
Sorted by name (accents ignored). Optional `?search=` filters by name. `equipment_count` = equipment in the category.

```json
200
{"data":[
  {"category_id":4,"category_name":"Áudio","description":"Microfones, gravadores e acessórios de som.","equipment_count":0,"created_at":"2026-12-07T00:40:41.000000Z","updated_at":"2026-12-07T00:40:41.000000Z"},
  {"category_id":1,"category_name":"Câmaras","description":"Câmaras fotográficas e de vídeo.","equipment_count":0,"created_at":"...","updated_at":"..."},
  ...
]}
```

`GET /categorias?search=lu` → only `Iluminação`.

### `GET /categorias/{id}`
```json
200
{"data":{"category_id":3,"category_name":"Iluminação","description":"Projetores, painéis LED e refletores.","equipment_count":0,"created_at":"...","updated_at":"..."}}
```

### `POST /categorias`
```json
{"category_name":"Drones","description":"Drones com câmara."}
```
```json
201
{"data":{"category_id":5,"category_name":"Drones","description":"Drones com câmara.","created_at":"2026-12-07T00:41:22.000000Z","updated_at":"2026-12-07T00:41:22.000000Z"}}
```
Name already taken: `422` `{"message":"Já existe uma categoria com este nome.","errors":{"category_name":["Já existe uma categoria com este nome."]}}`

### `PUT|PATCH /categorias/{id}`
PATCH may send only the fields to change.
```json
{"description":"Drones e estabilizadores."}
```
```json
200
{"data":{"category_id":5,"category_name":"Drones","description":"Drones e estabilizadores.","created_at":"...","updated_at":"..."}}
```

### `DELETE /categorias/{id}`
`204` when the category has no equipment. Otherwise:
```json
409
{"message":"Não é possível apagar uma categoria com equipamento associado."}
```
(Deleting it would also delete its equipment and their reservations, because of the cascading foreign key.)

---

## Equipamentos (RF02, RF03, RF14)

| Method | URL | Who | Success | Errors |
|---|---|---|---|---|
| GET | `/equipamentos` | any authenticated user | `200` | `401`, `422` |
| GET | `/equipamentos/{id}` | any authenticated user | `200` | `401`, `404` |
| POST | `/equipamentos` | administrador | `201` | `401`, `403`, `422` |
| PUT / PATCH | `/equipamentos/{id}` | administrador | `200` | `401`, `403`, `404`, `422` |
| DELETE | `/equipamentos/{id}` | administrador | `204` | `401`, `403`, `404`, `409` |

### Fields
| Field | Rules |
|---|---|
| `category_id` | required, must exist |
| `serial_number` | required, text, max 100, unique |
| `brand` | required, text, max 100 |
| `model` | required, text, max 100 |
| `state` | optional, `disponivel` (default) or `inativo` |
| `description` | optional, text, max 1000 |

The administrador cannot set `emprestado` or `manutencao`: those states come from the pickup and maintenance flows. Text must be valid UTF-8, otherwise `422`.

### `GET /equipamentos`
Sorted by brand, then model, 15 per page (`?per_page=`, max 100). Each item includes its `categoria`.

| Query | Effect |
|---|---|
| `search` | brand, model or serial number contains the text |
| `category_id` | only that category |
| `state` | `disponivel`, `emprestado`, `manutencao` or `inativo` |
| `inicio` + `fim` | only equipment available for `[inicio, fim)` (RN01, RN02). Both are required together and `fim` must be after `inicio`, otherwise `422` |

A `utilizador` never sees `inativo` equipment; gestor and administrador see everything.

```json
200
{"data":[
  {"equipment_id":3,"category_id":1,"serial_number":"SN-0001","brand":"Canon","model":"R5","state":"disponivel","description":"Corpo full frame.",
   "categoria":{"category_id":1,"category_name":"Câmaras","description":"Câmaras fotográficas e de vídeo.","created_at":"...","updated_at":"..."},
   "created_at":"...","updated_at":"..."}
],"links":{...},"meta":{...}}
```

`GET /equipamentos?inicio=2026-12-10&fim=2026-12-12` → only equipment with no approved reservation or maintenance in that period.

### `GET /equipamentos/{id}`
Same item as above inside `data`. A `utilizador` asking for an `inativo` equipment gets `404`.

### `POST /equipamentos`
```json
{"category_id":1,"serial_number":"SN-0001","brand":"Canon","model":"R5","description":"Corpo full frame."}
```
`201` with the created equipment (`state` is `disponivel`). Serial number already taken: `422` on `serial_number`.

### `PUT|PATCH /equipamentos/{id}`
PATCH may send only the fields to change. The `state` cannot change while the equipment is `emprestado` or `manutencao`: `422` on `state`. The other fields stay editable.

### `DELETE /equipamentos/{id}`
`204` when the equipment has no reservations and no maintenance. Otherwise:
```json
409
{"message":"Não é possível apagar um equipamento com reservas ou manutenções."}
```
(The history stays intact.)

---

## Reservas (RF04, RF05, RF08)

| Method | URL | Who | Success | Errors |
|---|---|---|---|---|
| GET | `/reservas` | any authenticated user (own reservations; gestor and administrador see all) | `200` | `401`, `422` |
| GET | `/reservas/{id}` | owner, gestor or administrador | `200` | `401`, `403`, `404` |
| POST | `/reservas` | any authenticated user | `201` | `401`, `422` |
| POST | `/reservas/{id}/aprovar` | gestor, administrador | `200` | `401`, `403`, `404`, `422` |
| POST | `/reservas/{id}/recusar` | gestor, administrador | `200` | `401`, `403`, `404`, `422` |
| DELETE | `/reservas/{id}` | owner, gestor or administrador | `200` | `401`, `403`, `404`, `422` |

There is no `PUT` or `PATCH`: to change a reservation, cancel it and book again. States: `pendente`, `aprovada`, `recusada`, `cancelada`.

### Fields (`POST /reservas`)
| Field | Rules |
|---|---|
| `equipamentos` | required, list of equipment ids |
| `start_date` | required, date, not in the past |
| `end_date` | required, date, after `start_date` |
| `observations` | optional, text, max 1000 |

The reservation always belongs to the logged-in user and starts `pendente`: `user_id` and `state` sent by the client are ignored. The business rules (dates, equipment exists, equipment available for `[start_date, end_date)`) are in `Reserva::book()` and answer `422` on the matching field (`start_date`, `end_date`, `equipamentos`).

### `GET /reservas`
Sorted by `start_date`, newest first, 15 per page (`?per_page=`, max 100). Optional `?state=` (`pendente`, `aprovada`, `recusada`, `cancelada`). Each reservation includes its `user` and its `equipamentos`.

```json
200
{"data":[
  {"reservation_id":7,"user_id":3,"start_date":"2026-12-20T10:00:00.000000Z","end_date":"2026-12-22T10:00:00.000000Z","state":"pendente","observations":"Para o casamento.",
   "user":{"user_id":3,"username":"testuser","email":"...","role":"utilizador","created_at":"..."},
   "equipamentos":[{"equipment_id":1,"category_id":1,"serial_number":"SN-0001","brand":"Canon","model":"R5","state":"disponivel","description":"...","created_at":"...","updated_at":"..."}],
   "created_at":"...","updated_at":"..."}
],"links":{...},"meta":{...}}
```

### `GET /reservas/{id}`
Same item inside `data`. Someone else's reservation: `403` (for a `utilizador`).

### `POST /reservas`
```json
{"equipamentos":[1,2],"start_date":"2026-12-20 10:00:00","end_date":"2026-12-22 10:00:00","observations":"Para o casamento."}
```
`201` with the reservation (`state` is `pendente`). Equipment not available in the period:
```json
422
{"message":"O equipamento Canon R5 (SN-0001) não está disponível nesse período.","errors":{"equipamentos":["O equipamento Canon R5 (SN-0001) não está disponível nesse período."]}}
```

### `POST /reservas/{id}/aprovar` and `/recusar`
No body. Only `pendente` reservations (otherwise `422` on `state`). Approving re-checks that every equipment is still available (`422` on `equipamentos`). `200` with the reservation (`aprovada` or `recusada`).

### `DELETE /reservas/{id}`
Cancels the reservation: it is **not deleted**, it stays with `state` `cancelada`, and the response is `200` with the reservation. Only `pendente` or `aprovada` reservations that were not picked up yet (otherwise `422` on `state`).

---

## Emprestimos (RF09)
Gestor and administrador only. A loan is history: there is no `PUT`, `PATCH` or `DELETE` (`405`).

| Method | URL | Who | Success | Errors |
|---|---|---|---|---|
| GET | `/emprestimos` | gestor, administrador | `200` | `401`, `403`, `422` |
| GET | `/emprestimos/{id}` | gestor, administrador | `200` | `401`, `403`, `404` |
| POST | `/emprestimos` | gestor, administrador | `201` | `401`, `403`, `422` |

### `GET /emprestimos`
Sorted by `picked_up_at`, newest first, 15 per page (`?per_page=`, max 100). Each loan includes its `reserva` (with `user` and `equipamentos`), the `manager` (who registered the pickup) and the `devolucao`, which is `null` until the return.

| Query | Effect |
|---|---|
| `em_curso=1` | only loans not returned yet |
| `atrasados=1` | only loans not returned whose reservation already ended (RN07) |

```json
200
{"data":[
  {"loan_id":4,"reservation_id":7,"manager_id":2,"picked_up_at":"2026-12-20T10:05:00.000000Z",
   "reserva":{"reservation_id":7,"user_id":3,"start_date":"...","end_date":"...","state":"aprovada","observations":null,"user":{...},"equipamentos":[{...}],"created_at":"...","updated_at":"..."},
   "manager":{"user_id":2,"username":"gestor","email":"...","role":"gestor","created_at":"..."},
   "devolucao":null,
   "created_at":"...","updated_at":"..."}
],"links":{...},"meta":{...}}
```

### `GET /emprestimos/{id}`
Same item inside `data`.

### `POST /emprestimos`
Registers the pickup of an approved reservation: creates the loan, with the logged-in user as `manager`, and marks the equipment as `emprestado`.
```json
{"reservation_id":7}
```
`201` with the loan. Errors (`422`): missing or unknown `reservation_id`; a reservation that is not `aprovada` or was already picked up (error on `state`).

---

## Devolucoes (RF10)
Gestor and administrador only. A return is history: there is no `PUT`, `PATCH` or `DELETE` (`405`).

| Method | URL | Who | Success | Errors |
|---|---|---|---|---|
| GET | `/devolucoes` | gestor, administrador | `200` | `401`, `403`, `422` |
| GET | `/devolucoes/{id}` | gestor, administrador | `200` | `401`, `403`, `404` |
| POST | `/devolucoes` | gestor, administrador | `201` | `401`, `403`, `422` |

### Fields (`POST /devolucoes`)
| Field | Rules |
|---|---|
| `loan_id` | required, must exist |
| `final_state` | required: `bom`, `danificado` or `incompleto` |
| `observations` | optional, text, max 1000 |

Text must be valid UTF-8, otherwise `422`.

### `GET /devolucoes`
Sorted by `returned_at`, newest first, 15 per page (`?per_page=`, max 100). Optional `?final_state=` (`bom`, `danificado` or `incompleto`). Each return includes its `emprestimo`, and the loan includes its `reserva` with the `user` and the `equipamentos`.

```json
200
{"data":[
  {"return_id":2,"loan_id":4,"returned_at":"2026-12-22T09:30:00.000000Z","final_state":"bom","observations":"Tudo certo.",
   "emprestimo":{"loan_id":4,"reservation_id":7,"manager_id":2,"picked_up_at":"...",
     "reserva":{"reservation_id":7,"user_id":3,"state":"aprovada","user":{...},"equipamentos":[{...}],"...":"..."},
     "created_at":"...","updated_at":"..."},
   "created_at":"...","updated_at":"..."}
],"links":{...},"meta":{...}}
```

### `GET /devolucoes/{id}`
Same item inside `data`.

### `POST /devolucoes`
Registers the return of a loan.
```json
{"loan_id":4,"final_state":"bom","observations":"Tudo certo."}
```
`201` with the return. The equipment of the reservation becomes `disponivel`; with `final_state` `danificado` it goes to `manutencao` and an open maintenance is created. Errors (`422`): missing or unknown `loan_id`, missing `final_state`, a `final_state` that is not one of the three (error on `final_state`), or a loan that was already returned (error on `state`).

---

## Manutencoes (RF11)
Gestor and administrador only. Only the motive and the end can be corrected (`PATCH`), and only a maintenance that has not started can be deleted. There is no `PUT` (`405`). It ends with `/terminar`.

| Method | URL | Who | Success | Errors |
|---|---|---|---|---|
| GET | `/manutencoes` | gestor, administrador | `200` | `401`, `403`, `422` |
| GET | `/manutencoes/{id}` | gestor, administrador | `200` | `401`, `403`, `404` |
| POST | `/manutencoes` | gestor, administrador | `201` | `401`, `403`, `422` |
| POST | `/manutencoes/{id}/terminar` | gestor, administrador | `200` | `401`, `403`, `404`, `422` |
| PATCH | `/manutencoes/{id}` | gestor, administrador | `200` | `401`, `403`, `404`, `422` |
| DELETE | `/manutencoes/{id}` | gestor, administrador | `204` | `401`, `403`, `404`, `409` |

### Fields (`POST /manutencoes`)
| Field | Rules |
|---|---|
| `equipment_id` | required, must exist |
| `motive` | required, text, max 255 |
| `start_date` | required, date |
| `end_date` | optional, date; without it the maintenance stays open |

Text must be valid UTF-8, otherwise `422`.

### `GET /manutencoes`
Sorted by `start_date`, newest first, 15 per page (`?per_page=`, max 100). Optional `?equipment_id=`. Each maintenance includes its `equipamento`.

```json
200
{"data":[
  {"maintenance_id":3,"equipment_id":5,"start_date":"2026-12-13T10:00:00.000000Z","end_date":null,"motive":"Limpeza do sensor.",
   "equipamento":{"equipment_id":5,"brand":"Canon","state":"manutencao","...":"..."},
   "created_at":"...","updated_at":"..."}
],"links":{...},"meta":{...}}
```

### `GET /manutencoes/{id}`
Same item inside `data`.

### `POST /manutencoes`
Schedules a maintenance.
```json
{"equipment_id":5,"motive":"Limpeza do sensor.","start_date":"2026-12-13 10:00:00","end_date":"2026-12-16 10:00:00"}
```
`201` with the maintenance. If it starts now or in the past, the equipment becomes `manutencao`; a future one only blocks its period. Errors (`422`): missing fields, unknown `equipment_id`, an `end_date` not after `start_date` (error on `end_date`), or an approved reservation of that equipment in the period (error on `start_date`).

### `POST /manutencoes/{id}/terminar`
Ends the maintenance now (no body). `200` with the maintenance; the equipment becomes `disponivel` unless another maintenance is still open. Errors (`422`): already ended (error on `end_date`) or not started yet (error on `start_date`).

### `PATCH /manutencoes/{id}`
Corrects a maintenance that has not ended. Only `motive` and `end_date` (`null` = open-ended); `equipment_id` and `start_date` are ignored because they would rewrite the past.
```json
{"motive":"Limpeza do sensor.","end_date":"2026-12-20 10:00:00"}
```
`200` with the maintenance. Errors (`422`): invalid format, a maintenance already ended, an `end_date` not after `start_date`, not in the future (to end now use `/terminar`), or with an approved reservation of that equipment in the longer period. All of them on `end_date`.

### `DELETE /manutencoes/{id}`
`204`, only if the maintenance has not started yet (scheduled by mistake). Otherwise `409`:
```json
{"message":"Só é possível apagar uma manutenção que ainda não começou."}
```

---

## Users (RF15)
Administrador only. Passwords are never returned.

| Method | URL | Who | Success | Errors |
|---|---|---|---|---|
| GET | `/users` | administrador | `200` | `401`, `403`, `422` |
| GET | `/users/{id}` | administrador | `200` | `401`, `403`, `404` |
| POST | `/users` | administrador | `201` | `401`, `403`, `422` |
| PUT / PATCH | `/users/{id}` | administrador | `200` | `401`, `403`, `404`, `422` |
| DELETE | `/users/{id}` | administrador | `204` | `401`, `403`, `404`, `409` |

### Fields
| Field | Rules |
|---|---|
| `username` | required, 3–50 characters, only letters, digits, `-` and `_` (no accents, no `@`), unique |
| `email` | required, valid email, max 255, unique ignoring case (stored lowercased) |
| `password` | required on create, min 8, must match `password_confirmation`; on update, only if changing it |
| `role` | optional: `utilizador` (default), `gestor` or `administrador` |

### `GET /users`
Sorted by username, **paginated** (15 per page). Query parameters, all optional:

| Parameter | Effect |
|---|---|
| `search` | username or email contains the text |
| `role` | only this role (`utilizador`, `gestor`, `administrador`) |
| `per_page` | 1–100 (default 15) |
| `page` | page number |

```json
GET /users?per_page=2
200
{"data":[
  {"user_id":3,"username":"admin","email":"admin@example.com","role":"administrador","created_at":"2026-12-07T00:41:25.000000Z"},
  {"user_id":2,"username":"gestor","email":"gestor@example.com","role":"gestor","created_at":"2026-12-07T00:41:25.000000Z"}
 ],
 "links":{"first":"http://localhost:8000/api/users?per_page=2&page=1","last":"...&page=2","prev":null,"next":"...&page=2"},
 "meta":{"current_page":1,"from":1,"last_page":2,"path":"http://localhost:8000/api/users","per_page":2,"to":2,"total":3,"links":[...]}}
```

### `GET /users/{id}`
```json
200
{"data":{"user_id":2,"username":"gestor","email":"gestor@example.com","role":"gestor","created_at":"2026-12-07T00:41:25.000000Z"}}
```

### `POST /users`
```json
{"username":"rita","email":"Rita@Example.com","password":"segredo123","password_confirmation":"segredo123","role":"gestor"}
```
```json
201
{"data":{"user_id":4,"username":"rita","email":"rita@example.com","role":"gestor","created_at":"2026-12-07T01:11:21.000000Z"}}
```
Validation errors: `422`, e.g. `{"message":"Este nome de utilizador já está a ser usado. (and 3 more errors)","errors":{"username":["Este nome de utilizador já está a ser usado."],"email":["O campo email tem de ser um endereço de email válido."],"password":["A confirmação do campo palavra-passe não coincide.","O campo palavra-passe tem de ter pelo menos 8 caracteres."]}}`

### `PUT|PATCH /users/{id}`
PATCH may send only the fields to change. Changing the role (RF15):
```json
{"role":"utilizador"}
```
```json
200
{"data":{"user_id":4,"username":"rita","email":"rita@example.com","role":"utilizador","created_at":"..."}}
```
- Setting a new `password` **logs the user out of every API client** (all their tokens are revoked). When admins change their own password, the token used in that request stays valid.
- Admins cannot take the `administrador` role away from their own account: `422` `{"errors":{"role":["Não pode retirar o papel de administrador à sua própria conta."]}}`

### `DELETE /users/{id}`
`204`, and the user's tokens are deleted. Otherwise `409`:
```json
{"message":"Não pode apagar a sua própria conta."}
{"message":"Não é possível apagar um utilizador com reservas ou empréstimos registados."}
```
(Deleting a user with history would also delete their reservations and the loans they registered, because of the cascading foreign keys.)

Together, the two self-protection rules mean there is always at least one administrador.

---

## Try it (PowerShell)
```powershell
php artisan migrate:fresh --seed
php artisan serve

# in another terminal (curl.exe, because "curl" is an alias in PowerShell)
curl.exe -X POST http://localhost:8000/api/login -H "Accept: application/json" -d login=admin -d password=password
curl.exe http://localhost:8000/api/categorias -H "Accept: application/json" -H "Authorization: Bearer <token>"
```
For bodies with accents, use Postman or a UTF-8 JSON file (`--data-binary @body.json -H "Content-Type: application/json"`): the Windows terminal may not send UTF-8.
