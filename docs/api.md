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
| `409` | Conflict with the current state (e.g. deleting a category that has equipment) |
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

## Try it (PowerShell)
```powershell
php artisan migrate:fresh --seed
php artisan serve

# in another terminal (curl.exe, because "curl" is an alias in PowerShell)
curl.exe -X POST http://localhost:8000/api/login -H "Accept: application/json" -d login=admin -d password=password
curl.exe http://localhost:8000/api/categorias -H "Accept: application/json" -H "Authorization: Bearer <token>"
```
For bodies with accents, use Postman or a UTF-8 JSON file (`--data-binary @body.json -H "Content-Type: application/json"`): the Windows terminal may not send UTF-8.
