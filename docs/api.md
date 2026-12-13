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
Name already taken: `422` `{"message":"The category name has already been taken.","errors":{"category_name":["The category name has already been taken."]}}`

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

## Equipamentos (RF01, RF03)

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
Validation errors: `422`, e.g. `{"message":"The username has already been taken. (and 2 more errors)","errors":{"username":[...],"email":[...],"password":["The password field must be at least 8 characters."]}}`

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
