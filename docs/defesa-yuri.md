# Defesa individual — Yuri Moreira (API + recurso Categoria ponta a ponta)

Rascunho de preparação para 18-12-2026.

Divisão do grupo: o João fez a base de dados e as regras de negócio; o Manuel a Web; eu a API. O enunciado pede que cada aluno seja responsável por um recurso completo (base de dados, Web e API, com CRUD). O meu recurso é a **Categoria** (`categorias`), a minha primeira API (changelogs 008 e 030). Os outros: João, Manutenção; Manuel, Equipamento.

## 1. Antes da defesa

```
php artisan migrate:fresh --seed
npm run build
php artisan serve
```

Contas do seeder (palavra-passe `password` para todas): `testuser` (utilizador), `gestor`, `admin`. Os dados são relativos a `now()`, por isso correr o seed no próprio dia.

Obter os tokens (o login tem limite de 5 tentativas por minuto por login + IP, por isso pedir os três logo no início). O campo chama-se `login` (aceita email ou username), não `email`:

```
curl -s -X POST http://localhost:8000/api/login -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"login":"admin","password":"password"}'
```

A resposta é `{"token":"...","token_type":"Bearer","user":{...}}`. Repetir com `gestor` e `testuser`. Guardar: `A=<token admin>`, `G=<token gestor>`, `U=<token testuser>`. Todos os pedidos seguintes levam:

```
-H "Accept: application/json" -H "Content-Type: application/json" -H "Authorization: Bearer $A"
```

Ver a linha na base de dados (alternativa ao phpMyAdmin):

```
php artisan tinker --execute='App\Models\Categoria::latest("category_id")->first()->toArray()'
```

## 2. Recurso ponta a ponta: Categoria

Uma categoria agrupa equipamento (Câmaras, Lentes, Iluminação, Áudio). Só o administrador escreve (RF13); qualquer utilizador autenticado lê. Uma categoria com equipamento não se apaga.

| Camada | Ficheiro | O que mostrar |
|---|---|---|
| Migration | `database/migrations/2026_11_04_230242_create_categorias_table.php` (14-19) | `id('category_id')`, `category_name` (`string`), `description` (`text` anulável), `timestamps`. Não há índice único em `category_name`: a unicidade é validada no Form Request. |
| Migration (lado de `equipamentos`) | `database/migrations/2026_11_04_230244_create_equipamentos_table.php` (16) | `category_id` com `constrained()` e `cascadeOnDelete()`. É por isso que apagar uma categoria apagaria o equipamento. |
| Modelo | `app/Models/Categoria.php` (10-40) | `$fillable` (19-22), relação `equipamentos()` (27-30) e `canBeDeleted()` (36-39): só categorias sem equipamento se apagam. |
| Factory | `database/factories/CategoriaFactory.php` | Nome único com `fake()->unique()->words(2, true)`. |
| Seeder | `database/seeders/CategoriaSeeder.php` | Câmaras, Lentes, Iluminação, Áudio com `firstOrCreate`; chamado por `DatabaseSeeder`. |
| Form Request | `app/Http/Requests/StoreCategoriaRequest.php` (24-30) e `UpdateCategoriaRequest.php` (24-32) | `category_name` obrigatório, até 100, `Rule::unique`, `ValidUtf8`. No Update `sometimes` e `unique(...)->ignore($this->route('categoria'))`. A Web usa os mesmos. |
| Mensagens | `lang/pt_PT/validation.php` (114-117) | "Já existe uma categoria com este nome." |
| Web (rotas) | `routes/web.php` (62, dentro de `can:administrar`) | `Route::resource('categorias', ...)->except('show')`: nomes `admin.categorias.*`, URLs `/admin/categorias`, `/admin/categorias/criar`, `/admin/categorias/{id}/editar`. |
| Web (controlador) | `app/Http/Controllers/Web/Admin/CategoriaController.php` (13-59) | `index`, `create`, `store`, `edit`, `update`, `destroy`; o destroy usa `canBeDeleted()`. |
| Web (vistas) | `resources/views/admin/categorias/{index,form}.blade.php` | Tabela com a contagem de equipamento, formulário partilhado por criar e editar. |
| API (rotas) | `routes/api.php` (26-30 leitura, 93-102 escrita) | Leitura para qualquer utilizador autenticado; escrita dentro de `can:administrar`. `PUT` e `PATCH` para o mesmo método. |
| API (controlador) | `app/Http/Controllers/Api/CategoriaController.php` (14-74) | `index` com `withCount('equipamentos')`, pesquisa e ordem sem acentos; `show`; `store` (201); `update`; `destroy` (204 ou 409). |
| API Resource | `app/Http/Resources/CategoriaResource.php` | `category_id`, `category_name`, `description`, `equipment_count` (só com `whenCounted`), datas. |
| Gate | `app/Providers/AppServiceProvider.php` (`administrar`) | `$user->isAdmin()`; `can:administrar` nas rotas de escrita Web e API. |
| Testes | `tests/Feature/Api/CategoriaTest.php` (16 métodos de teste) e `tests/Feature/Web/AdminPagesTest.php` (45-85) | API: lista, pesquisa, ordem, 404, 403 por papel, 422, 409. Web: criar, editar, apagar, nome único, categoria com equipamento. |

### CRUD

| Operação | Web (rota) | API (método + URL) | Regra / validação |
|---|---|---|---|
| Criar | `GET /admin/categorias/criar`, `POST /admin/categorias` (`admin.categorias.store`) | `POST /api/categorias` (201) | `StoreCategoriaRequest`: nome obrigatório, até 100, único, UTF-8 válido. |
| Ler (lista) | `GET /admin/categorias` (`admin.categorias.index`) | `GET /api/categorias?search=` (200) | Ordenada por nome sem acentos; `equipment_count`. Qualquer utilizador autenticado na API; só o administrador na Web. |
| Ler (uma) | não existe página própria | `GET /api/categorias/{id}` (200, 404) | A Web não tem `show`: a lista já mostra tudo. |
| Atualizar | `GET /admin/categorias/{id}/editar`, `PUT /admin/categorias/{id}` | `PUT` ou `PATCH /api/categorias/{id}` (200) | `UpdateCategoriaRequest`: pode manter o próprio nome; o PATCH envia só os campos a mudar. |
| Apagar | `DELETE /admin/categorias/{id}` | `DELETE /api/categorias/{id}` (204) | `Categoria::canBeDeleted()`: com equipamento, aviso na Web e 409 na API ("Não é possível apagar uma categoria com equipamento associado."). |

## 3. Demonstração (7 a 8 minutos)

**A. Categoria ponta a ponta (cerca de 4 minutos)**

1. **Web, `admin`**, Categorias: criar "Drones" → aparece com 0 equipamentos. Criar outra "Drones" → erro "Já existe uma categoria com este nome." com os campos mantidos. Editar a descrição. Apagar "Drones" → apagada; tentar apagar "Câmaras" → aviso a vermelho.
2. **API com curl** (admin):
   - Criar (201):
     `curl -s -X POST http://localhost:8000/api/categorias -H "Accept: application/json" -H "Content-Type: application/json" -H "Authorization: Bearer $A" -d '{"category_name":"Drones","description":"Drones com câmara."}'`
   - 422 com mensagem em português: repetir o mesmo pedido → `{"message":"Já existe uma categoria com este nome.","errors":{"category_name":["Já existe uma categoria com este nome."]}}`
   - 403 com o papel errado: o mesmo `POST` com `Bearer $G` (ou `$U`) → `{"message":"Não tem permissão para aceder a este recurso."}`
   - 401 sem token: o mesmo `GET /api/categorias` sem `Authorization`.
   - `PATCH /api/categorias/<id>` com `{"description":"Drones e estabilizadores."}` (200); `GET /api/categorias/<id>` (200); `GET /api/categorias/9999` (404).
   - `DELETE /api/categorias/<id>` da nova (204) e de `1` (409).
3. **Base de dados:** `php artisan tinker --execute='App\Models\Categoria::latest("category_id")->first()->toArray()'` (ou phpMyAdmin, tabela `categorias`) logo a seguir ao POST e outra vez depois do DELETE.

**B. A minha camada: API (cerca de 4 minutos)**

1. Autenticação Sanctum: `POST /api/login` com `{"login","password"}`; `GET /api/me`; `POST /api/logout` apaga só o token usado (`AuthController`, `tests/Feature/Api/AuthTest.php`). Mostrar o limite: 6 logins errados seguidos → o sexto devolve 429 com `Retry-After` (`throttle:login`, 5 por minuto por login + IP, definido em `AppServiceProvider`). O limite geral é 60 por minuto por IP (`throttleApi()` em `bootstrap/app.php`).
2. **Fluxo de Reservas pela API** (equipamento e datas livres: escolher o id em `GET /api/equipamentos?state=disponivel&inicio=2027-03-01&fim=2027-03-03`; usar a seguir `E=<id>`):
   - Criar como utilizador (201, `state` `pendente`):
     `curl -s -X POST http://localhost:8000/api/reservas -H "Accept: application/json" -H "Content-Type: application/json" -H "Authorization: Bearer $U" -d '{"equipamentos":[E],"start_date":"2027-03-01 10:00","end_date":"2027-03-03 10:00","observations":"Demo"}'` e guardar `reservation_id` (`R`).
   - Aprovar como gestor: `curl -s -X POST http://localhost:8000/api/reservas/R/aprovar -H "Accept: application/json" -H "Authorization: Bearer $G"` (200, `aprovada`). Repetir → 422 "Só é possível aprovar reservas pendentes."
   - Levantamento: `POST /api/emprestimos` com `{"reservation_id":R}` e `Bearer $G` (201); o equipamento passa a `emprestado`. O utilizador a tentar o mesmo → 403.
   - Devolução: `POST /api/devolucoes` com `{"loan_id":L,"final_state":"bom"}` (201); o equipamento volta a `disponivel`. `final_state` aceita `bom`, `danificado`, `incompleto`.
   - Mostrar uma recusa de regra: criar outra reserva com o mesmo equipamento e período depois de aprovada a primeira → 422 "O equipamento ... não está disponível nesse período."
3. Resources e documentação: abrir `docs/api.md` (uma secção por recurso, com tabela de métodos, códigos e exemplos) e um Resource (`app/Http/Resources/`).
4. Erros JSON em português: `$exceptions->shouldRenderJsonWhen(...)` em `bootstrap/app.php` força JSON em `api/*`; 401 `{"message":"Unauthenticated."}`; 403 com a mensagem do `Gate::defaultDenialResponse`; 422 com mensagens de `lang/pt_PT/validation.php`.

## 4. Onde está cada coisa

| O quê | Ficheiro |
|---|---|
| Rotas da API | `routes/api.php` |
| Login, logout, `me` | `app/Http/Controllers/Api/AuthController.php` |
| Controladores da API | `app/Http/Controllers/Api/` (um por recurso) |
| API Resources | `app/Http/Resources/` |
| Form Requests (partilhados com a Web) | `app/Http/Requests/` |
| Limites de pedidos | `app/Providers/AppServiceProvider.php` (`RateLimiter::for('api')` e `'login'`), `bootstrap/app.php` (`throttleApi()`) |
| Tokens | Sanctum, tabela `personal_access_tokens` (`2026_12_06_220255_create_personal_access_tokens_table.php`) |
| Gates | `app/Providers/AppServiceProvider.php`; `can:gerir` e `can:administrar` em `routes/api.php` |
| Regras de negócio chamadas pela API | `app/Models/` (`Reserva::book()`, `approve()`, `pickUp()`, `Emprestimo::registerReturn()`...) |
| Documentação | `docs/api.md` (anexo A do relatório) |
| Testes da API | `tests/Feature/Api/` (174 testes, um ficheiro por recurso) |
| Categoria na Web | `app/Http/Controllers/Web/Admin/CategoriaController.php`, `resources/views/admin/categorias/` |

## 5. Perguntas prováveis

**Porque é que `category_name` não tem índice único na migration?**
Foi uma decisão de validação: a unicidade está em `StoreCategoriaRequest`/`UpdateCategoriaRequest` (`Rule::unique`), que dá a mensagem em português. Um `unique` na base de dados seria uma segunda defesa contra duas gravações em simultâneo; é uma melhoria que faria a seguir.

**Porque é que apagar uma categoria com equipamento dá 409 e não deixa a FK apagar em cascata?**
A FK de `equipamentos.category_id` tem `cascadeOnDelete`, por isso apagar a categoria apagaria o equipamento e as reservas. `Categoria::canBeDeleted()` impede isso; a API devolve 409 porque o pedido é válido mas o estado atual não o permite, e a Web mostra um aviso.

**Porque é que a regra de apagar está no modelo?**
A Web e a API chamam o mesmo `canBeDeleted()`, por isso nunca se contradizem. Cada controlador só traduz o resultado (409 ou aviso).

**Form Request ou validação no controlador?**
Form Request: as regras ficam numa classe, são partilhadas pela API e pela Web e dão 422 automaticamente. O `UpdateCategoriaRequest` usa `sometimes` para o PATCH e `ignore()` para a categoria manter o seu nome.

**Quando é que se usa 201, 204, 403, 404, 409, 422?**
201 ao criar; 204 ao apagar (sem corpo); 403 com sessão mas sem papel (`can:administrar`); 401 sem token; 404 quando o id não existe (route model binding); 409 quando o estado atual impede (categoria com equipamento); 422 quando os dados são inválidos.

**O que é um API Resource e porque é que o usam?**
`CategoriaResource` define o formato JSON de uma categoria: escolhe os campos, esconde o que não deve sair e acrescenta `equipment_count` só quando o controlador usou `withCount`. Os dados vêm dentro de `data`. A resposta não depende da estrutura interna do modelo.

**Como funciona a autenticação da API?**
`POST /api/login` valida `login` (email ou username) e `password`, e devolve um token Sanctum (`createToken`). Os pedidos seguintes levam `Authorization: Bearer <token>` e passam por `auth:sanctum`. `POST /api/logout` apaga só o token usado. Credenciais erradas dão a mesma mensagem nos dois casos ("Credenciais inválidas.") para não revelar que contas existem.

**Como funciona o rate limiting?**
Todas as rotas `/api` têm 60 pedidos por minuto por IP (`throttleApi()` e `RateLimiter::for('api')`). O login tem `throttle:login`: 5 por minuto por combinação login + IP, contra tentativas de adivinhar a palavra-passe. Ao exceder: 429 com `Retry-After`. Testado em `AuthTest`.

**Porque é que a API devolve JSON mesmo em erros?**
`shouldRenderJsonWhen` em `bootstrap/app.php` trata todos os pedidos a `api/*` como JSON, e os pedidos levam `Accept: application/json`. Sem isso um 401 redirecionaria para a página de login.

**Como protegem as rotas por papel?**
Gates em `AppServiceProvider` (`gerir`, `administrar`, `reservar`, `aceder-reserva`) e `can:` nas rotas. Escrita de categorias e equipamento: `can:administrar`; manutenções, empréstimos e devoluções: `can:gerir`. Uma reserva alheia dá 403 por `Gate::authorize('aceder-reserva', $reserva)`.

**Porque é que cancelar uma reserva é `DELETE` e não apaga a linha?**
É o verbo REST para "remover da lista de ativas", mas a reserva fica na base de dados com `state = cancelada` para manter o histórico. Responde 200 com a reserva (não 204).

**Como evitam N+1 consultas e como paginam?**
`with()` nas relações (`equipamento`, `reserva.user`) e `withCount('equipamentos')` nas categorias. Listas grandes paginam com `paginate(15)` e `?per_page=` (máximo 100); as categorias são poucas e vêm todas, ordenadas em PHP sem acentos porque o SQLite põe "Áudio" depois de "Z".

**Como testaram a API?**
Um ficheiro por recurso em `tests/Feature/Api/` (174 testes no total): sem token (401), papel errado (403), validação (422), 404, 409 e o caso feliz. A suite completa tem 392 testes e passa.

**Onde estão as regras de negócio e porque não na API?**
Nos modelos (do João): a API chama `Reserva::book()`, `approve()`, `pickUp()` e `Emprestimo::registerReturn()`. A API só valida o formato, autoriza e traduz o resultado em código HTTP.

**O que faria a seguir?**
Índice único em `categorias.category_name`; versionar a API (`/api/v1`); tokens com permissões (abilities) e expiração; corrigir o exemplo de 422 em `docs/api.md` para a mensagem em português.

## 6. O que dizer

- Fiz a camada da API, e o meu recurso ponta a ponta é a Categoria: tabela `categorias`, modelo, Web e API com CRUD completo.
- A autenticação é por token Sanctum: `POST /api/login` com `login` e `password`, e `Authorization: Bearer` nos restantes pedidos.
- As rotas de escrita estão protegidas por Gate (`can:administrar`); um papel errado recebe 403 com mensagem em português.
- A validação é em Form Requests partilhados com a Web; os códigos são 201, 204, 401, 403, 404, 409 e 422.
- Decisão: a regra "uma categoria com equipamento não se apaga" está em `Categoria::canBeDeleted()`, porque a FK faz cascata e a Web e a API têm de concordar.
- Há limites de pedidos: 60 por minuto por IP e 5 por minuto no login.
- Os Resources dão o formato do JSON e `docs/api.md` documenta cada endpoint.
- A API chama as regras do João nos modelos (reserva, levantamento, devolução); mostrei o fluxo completo com curl. A seguir: índice único no nome, versionar a API, tokens com abilities.
