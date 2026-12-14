# Defesa individual — João Bento (base de dados e regras de negócio + recurso Manutenção ponta a ponta)

Rascunho de preparação para 18-12-2026.

Divisão do grupo: eu fiz a camada de base de dados e regras de negócio; o Manuel a Web; o Yuri a API. O enunciado pede que cada aluno seja responsável por um recurso completo (base de dados, Web e API, com CRUD). O meu recurso é a **Manutenção** (`manutencoes`), porque é onde as minhas regras de negócio (RN01/RN02, estado `manutencao`) aparecem de ponta a ponta. Os outros: Manuel, Equipamento; Yuri, Categoria.

## 1. Antes da defesa

```
php artisan migrate:fresh --seed
npm run build
php artisan serve
```

Contas do seeder (palavra-passe `password` para todas): `testuser` (utilizador), `gestor`, `admin`. Os dados são relativos a `now()`, por isso correr o seed no próprio dia.

Obter tokens (o login tem limite de 5 tentativas por minuto por login + IP: pedir os dois tokens logo no início):

```
curl -s -X POST http://localhost:8000/api/login -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"login":"gestor","password":"password"}'
curl -s -X POST http://localhost:8000/api/login -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"login":"testuser","password":"password"}'
```

A resposta traz `token`. Guardar em variáveis: `G=<token do gestor>`, `U=<token do testuser>`. Todos os pedidos seguintes levam `-H "Accept: application/json" -H "Authorization: Bearer $G"`.

Ver a linha na base de dados (alternativa ao phpMyAdmin):

```
php artisan tinker --execute='App\Models\Manutencao::latest("maintenance_id")->first()->toArray()'
```

Seed: o `EquipamentoSeeder` cria uma manutenção já terminada (A7 IV, "Limpeza do sensor.") e o `ReservaSeeder` cria uma manutenção em aberto (equipamento devolvido danificado, "Reparação após devolução danificada.").

## 2. Recurso ponta a ponta: Manutenção

Uma manutenção é um período em que um equipamento não pode ser reservado (RN02). Sem `end_date` fica em aberto. Se começa já, o equipamento passa a `manutencao`; terminá-la liberta-o. Não pode sobrepor-se a uma reserva aprovada.

| Camada | Ficheiro | O que mostrar |
|---|---|---|
| Migration | `database/migrations/2026_11_04_230250_create_manutencoes_table.php` (15-27) | Chave primária `maintenance_id`; FK `equipment_id` para `equipamentos` com `cascadeOnDelete`; `end_date` anulável (= em aberto); `motive` em `text`; CHECK `end_date IS NULL OR end_date >= start_date`, só em MySQL. |
| Migration | `database/migrations/2026_12_08_000000_require_end_after_start.php` (11-20) | Torna o CHECK mais estrito: `end_date > start_date` (período `[início, fim)`, datas iguais seriam um período vazio). |
| Modelo | `app/Models/Manutencao.php` (13-121) | `$fillable` (21-26), `casts()` para `datetime` (28-34), relação `equipamento()` (117), e os métodos de negócio: `finish()` (39-65), `updateDetails()` (73-104), `canBeDeleted()` (109-112). |
| Regras no modelo | `Manutencao::finish()` | "Esta manutenção já foi terminada." e "Esta manutenção ainda não começou." (terminar já deixaria o fim antes do início, RN03). Numa transação: põe `end_date = now()` e só volta o equipamento a `disponivel` se estava em `manutencao` e não há outra manutenção aberta. |
| Regras no modelo | `Manutencao::updateDetails()` | Só `motive` e `end_date` mudam. Recusa: já terminada; fim antes do início ("A data de fim tem de ser posterior à data de início."); fim no passado ("... Para terminar já, use terminar."); reservas aprovadas no período mais largo ("O equipamento tem reservas aprovadas nesse período."). |
| Regras no modelo | `Equipamento::startMaintenance()` (`app/Models/Equipamento.php`, 110-139) | Fim posterior ao início; sem reservas aprovadas no período (`hasApprovedReservationBetween`, 60-73; sem fim conta até `9999-12-31`); cria a manutenção e, se `start <= now()`, põe o equipamento em `manutencao`, tudo em `DB::transaction`. |
| Regra de disponibilidade | `Equipamento::hasMaintenanceBetween()` (78-86) e `isAvailable()` (91-105) | RN02: uma manutenção bloqueia o equipamento no período; sem `end_date` bloqueia para sempre. |
| Factory | `database/factories/ManutencaoFactory.php` | Equipamento criado pela factory, início no próximo mês, fim 1 a 7 dias depois. |
| Seeder | `database/seeders/EquipamentoSeeder.php` (50-58) e `database/seeders/ReservaSeeder.php` (devolução danificada) | Uma manutenção fechada no passado e uma em aberto. |
| Form Request | `app/Http/Requests/StoreManutencaoRequest.php` (24-32) e `UpdateManutencaoRequest.php` (24-30) | Só validam o formato (`equipment_id` existe, `motive` obrigatório até 255, datas válidas). No Update, `sometimes` e só `motive` e `end_date`. As regras de negócio estão no modelo. |
| Web (rotas) | `routes/web.php` (43-58, dentro de `can:gerir`) | `gestao.manutencoes.*` (resource sem `show`) e `POST gestao/manutencoes/{manutencao}/terminar`. |
| Web (controlador) | `app/Http/Controllers/Web/Gestao/ManutencaoController.php` (18-124) | `index` com filtro por estado (em curso, agendada, terminada, todas), `create`, `store`, `edit`, `update`, `finish`, `destroy`. Os erros das regras voltam ao formulário. |
| Web (vistas) | `resources/views/gestao/manutencoes/{index,create,edit}.blade.php` | Lista com separadores de estado, formulário de criação (equipamento, motivo, início, fim opcional) e de edição (motivo e fim). |
| API (rotas) | `routes/api.php` (74-89, dentro de `can:gerir`) | `GET/POST /manutencoes`, `GET/PATCH/DELETE /manutencoes/{id}`, `POST /manutencoes/{id}/terminar`. |
| API (controlador) | `app/Http/Controllers/Api/ManutencaoController.php` (14-90) | Chama os mesmos métodos do modelo; 201 na criação, 204 ao apagar, 409 se já começou. |
| API Resource | `app/Http/Resources/ManutencaoResource.php` | `maintenance_id`, `equipment_id`, datas, `motive`, `equipamento` só quando carregado (`whenLoaded`). |
| Gate | `app/Providers/AppServiceProvider.php` (`gerir`) | `hasRole(Gestor, Administrador)`; `can:gerir` nas duas rotas. O utilizador recebe 403 "Não tem permissão para aceder a este recurso.". |
| Testes | `tests/Feature/MaintenanceTest.php` (11 testes), `tests/Feature/Api/ManutencaoTest.php` (22), `tests/Feature/Web/GestaoPagesTest.php` (165-243, 4 testes de manutenção), `tests/Feature/AvailabilityTest.php` (manutenção bloqueia) | Regras no modelo, API (listar, ver, criar, terminar, PATCH, DELETE, 403, 404, 422, 409) e Web. |

### CRUD

| Operação | Web (rota) | API (método + URL) | Regra / validação |
|---|---|---|---|
| Criar | `GET gestao/manutencoes/criar`, `POST gestao/manutencoes` (`gestao.manutencoes.store`) | `POST /api/manutencoes` (201) | `StoreManutencaoRequest` (formato) + `Equipamento::startMaintenance()`: fim depois do início; sem reserva aprovada no período. Começa já: equipamento passa a `manutencao`. |
| Ler (lista) | `GET gestao/manutencoes?estado=em_curso\|agendada\|terminada\|todas` (`gestao.manutencoes.index`) | `GET /api/manutencoes?equipment_id=&per_page=` | Só gestor e administrador. A API pagina (15 por omissão, máximo 100). |
| Ler (uma) | não existe página própria (a lista mostra tudo) | `GET /api/manutencoes/{id}` | 404 se não existir. |
| Atualizar | `GET gestao/manutencoes/{id}/editar`, `PUT gestao/manutencoes/{id}` | `PATCH /api/manutencoes/{id}` (PUT dá 405) | Só `motive` e `end_date`; `Manutencao::updateDetails()`. Uma manutenção terminada é histórico. |
| Apagar | `DELETE gestao/manutencoes/{id}` | `DELETE /api/manutencoes/{id}` (204) | `Manutencao::canBeDeleted()`: só se ainda não começou. Senão aviso na Web e 409 na API. |
| Terminar (ação extra) | `POST gestao/manutencoes/{id}/terminar` | `POST /api/manutencoes/{id}/terminar` | `Manutencao::finish()`: põe o fim em agora e liberta o equipamento. |

## 3. Demonstração (7 a 8 minutos)

**A. Manutenção ponta a ponta (cerca de 5 minutos)**

1. **Web, `gestor`**, menu Manutenções: lista "em curso" (a manutenção em aberto do seed). Nova manutenção sobre um equipamento com reserva aprovada futura (ver "Reservas" aprovadas) → erro "O equipamento tem reservas aprovadas nesse período." no formulário, com os campos mantidos.
2. Criar uma manutenção que começa já num equipamento livre → aparece "Manutenção registada."; no catálogo o equipamento fica "em manutenção". Editar o motivo e o fim. Terminar → o equipamento volta a disponível. Criar outra com início futuro e apagá-la; tentar apagar a que já começou → erro.
3. **API com curl** (gestor):
   - Criar (201), no Sennheiser EW 112P G4 (id 12: depois de `migrate:fresh --seed` não tem reservas nem manutenções):
     `curl -s -X POST http://localhost:8000/api/manutencoes -H "Accept: application/json" -H "Content-Type: application/json" -H "Authorization: Bearer $G" -d '{"equipment_id":12,"motive":"Limpeza geral","start_date":"2027-02-01 09:00","end_date":"2027-02-03 18:00"}'`
   - 422 com mensagem em português: o mesmo pedido com `"end_date":"2027-01-01 09:00"` → `"A data de fim tem de ser posterior à data de início."`
   - 403 com o papel errado: `GET /api/manutencoes` com `Authorization: Bearer $U` → `{"message":"Não tem permissão para aceder a este recurso."}`
   - PATCH: `curl -s -X PATCH .../api/manutencoes/<id> -d '{"motive":"Limpeza e calibração"}'` (200). DELETE da manutenção futura → 204; DELETE de uma em curso → 409.
4. **Base de dados:** `php artisan tinker --execute='App\Models\Manutencao::latest("maintenance_id")->first()->toArray()'` (ou phpMyAdmin, tabela `manutencoes`): mostrar `equipment_id`, `end_date` nulo numa em aberto, e a CHECK em `SHOW CREATE TABLE manutencoes`.

**B. A minha camada: base de dados e regras de negócio (cerca de 3 minutos)**

1. Esquema: abrir `database/migrations/` e o modelo de dados (chaves `*_id`, FK, `cascadeOnDelete`, `unique` em `serial_number`, `reservation_id` e `loan_id`).
2. Relações em `app/Models/` (`Reserva::equipamentos()` é `belongsToMany` com a tabela `reserva_equipamento`).
3. Regras RN01 a RN07: `Equipamento::isAvailable()`, `Reserva::book()`, `approve()`, `pickUp()`, `Emprestimo::registerReturn()`, `scopeOverdue()`. Correr `php artisan test --compact tests/Feature/BusinessRulesTest.php`.
4. Factories e seeders: `php artisan migrate:fresh --seed` e mostrar os cenários do `ReservaSeeder`.
5. Gates do #125: `AppServiceProvider` (`reservar`, `gerir`, `administrar`, `aceder-reserva`) e `tests/Feature/GatesTest.php`.

## 4. Onde está cada coisa

| O quê | Ficheiro |
|---|---|
| Esquema | `database/migrations/` (11 ficheiros) |
| Modelos e regras | `app/Models/{Manutencao,Equipamento,Reserva,Emprestimo,Devolucao,Categoria,User}.php` |
| Relações | métodos de relação nos modelos, testados em `tests/Feature/RelationsTest.php` |
| RN01 a RN07 | `tests/Feature/BusinessRulesTest.php`, `AvailabilityTest.php`, `MaintenanceTest.php`, `PickupTest.php`, `ReturnTest.php` |
| Factories e seeders | `database/factories/`, `database/seeders/` |
| Gates | `app/Providers/AppServiceProvider.php`, `tests/Feature/GatesTest.php` |
| Manutenção na Web | `app/Http/Controllers/Web/Gestao/ManutencaoController.php`, `resources/views/gestao/manutencoes/` |
| Manutenção na API | `app/Http/Controllers/Api/ManutencaoController.php`, `app/Http/Resources/ManutencaoResource.php`, `docs/api.md` |
| Relatório | `docs/report/report.md` (tabela das regras na secção 3) |

## 5. Perguntas prováveis

**Porque é que `equipment_id` em `manutencoes` tem `cascadeOnDelete`?**
Uma manutenção não tem sentido sem o equipamento. Mas na aplicação um equipamento com reservas ou manutenções não se apaga (`Equipamento::canBeDeleted()`), por isso a cascata só atua em equipamentos sem histórico. A mesma proteção existe em `Categoria::canBeDeleted()`, porque a FK de `equipamentos.category_id` também faz cascata.

**Porque é que `end_date` é anulável?**
Uma manutenção pode não ter data de fim prevista. `null` quer dizer "em aberto"; em `hasMaintenanceBetween()` conta como para sempre e em `startMaintenance()` usa-se `9999-12-31` para procurar reservas aprovadas.

**Que constraints tem a tabela e porque só em MySQL?**
Chave primária `maintenance_id`, FK para `equipamentos` e CHECK `end_date IS NULL OR end_date > start_date`. O SQLite (usado nos testes) não deixa acrescentar CHECK com `ALTER`, por isso a migration só o cria em MySQL (`DB::getDriverName() === 'mysql'`, com um comentário `shortcut:`). A validação da aplicação continua a ser obrigatória e é essa que os testes cobrem.

**Porque é que a regra está no modelo e não no controlador ou no Form Request?**
A Web e a API chamam `startMaintenance()`, `finish()` e `updateDetails()`, por isso a regra existe uma só vez. O Form Request só valida o formato (campo obrigatório, data válida, tamanho). Os testes de regra (`MaintenanceTest`) não precisam de HTTP.

**Qual é a diferença entre Form Request e validação no modelo?**
O Form Request valida o que vem no pedido, sem olhar para a base de dados (a exceção é `exists`). O modelo valida o estado do negócio: sobreposição com reservas, se a manutenção já terminou, se o fim é futuro. O modelo lança `ValidationException`, que a API devolve como 422 com `errors` e a Web mostra no campo.

**Porque é que `DELETE` devolve 409 e não 422?**
O pedido está bem formado; o que impede é o estado atual (a manutenção já começou). A regra está em `Manutencao::canBeDeleted()` e o controlador só a traduz para 409. As outras recusas (datas, reservas aprovadas) são erros de validação do pedido e dão 422.

**Porque é que `PATCH` só altera `motive` e `end_date`?**
Mudar o início ou o equipamento reescreveria o passado e podia criar sobreposições. O `UpdateManutencaoRequest` só aceita esses dois campos. `PUT` não existe nesta rota (405).

**Como é que a manutenção bloqueia a disponibilidade e o que é o estado `manutencao`?**
`isAvailable()` chama `hasMaintenanceBetween()` (RN02), por isso o período fica bloqueado mesmo que a manutenção seja futura. O estado `manutencao` do equipamento só se põe quando a manutenção já começou (`startMaintenance()`) ou quando uma devolução vem danificada (RN06); `finish()` volta a `disponivel` só se não há outra manutenção aberta.

**O que acontece a uma devolução danificada?**
`Emprestimo::registerReturn()` põe os equipamentos em `manutencao`; o seed mostra o caso com uma manutenção em aberto. O gestor termina-a na página Manutenções.

**Porque é que há transações?**
`startMaintenance()` e `finish()` fazem duas escritas (a manutenção e o estado do equipamento); com `DB::transaction` ou fica tudo ou nada.

**Como se protege a rota (Gates)?**
`Gate::define('gerir', ...)` em `AppServiceProvider` (gestor e administrador) e `can:gerir` nas rotas Web e API. Um utilizador recebe 403 com a mensagem em português (`Gate::defaultDenialResponse`), um visitante 401 na API ou redirecionamento ao login na Web.

**Porque Gates e não o middleware `role:`?**
Foi o que a ficha 6 e o projeto de referência ensinam, e a regra fica num sítio que rotas, controladores e vistas partilham (`@can`). O middleware `role:` foi retirado no #125 (changelog 041).

**Como testaram?**
Testes de funcionalidade com `RefreshDatabase`: `MaintenanceTest` (11) para o modelo, `Api/ManutencaoTest` (22) para a API (todos os códigos 200, 201, 204, 401, 403, 404, 405, 409, 422), e 4 testes na Web em `GestaoPagesTest`. A suite completa tem 392 testes e passa.

**Qual é a diferença entre `hasMany` e `belongsToMany` aqui?**
`Equipamento::manutencoes()` é `hasMany` (uma manutenção pertence a um equipamento). `Equipamento::reservas()` é `belongsToMany` através de `reserva_equipamento`, porque uma reserva tem vários equipamentos e um equipamento aparece em várias reservas.

**Porque é que o período é `[início, fim)`?**
Para uma reserva que acaba às 10:00 não chocar com outra que começa às 10:00. A CHECK passou a `>` por isso (migration `2026_12_08`).

**O que faria a seguir?**
Uma página de detalhe da manutenção e histórico por equipamento; um índice único ou `EXCLUDE`-like para impedir sobreposições também na base de dados; uma coluna `state` calculada para as manutenções agendadas.

## 6. O que dizer

- Fiz a base de dados e as regras de negócio; o meu recurso ponta a ponta é a Manutenção: tabela `manutencoes`, modelo, Web e API com CRUD completo.
- A regra vive no modelo (`startMaintenance`, `finish`, `updateDetails`, `canBeDeleted`) e a Web e a API só a chamam. Assim os dois nunca se contradizem e testa-se sem HTTP.
- O Form Request valida o formato; o modelo valida o negócio (sobreposição com reservas aprovadas, fim depois do início, manutenção já terminada).
- Escolhas na base de dados: `end_date` anulável para "em aberto", CHECK `end_date > start_date` em MySQL (limite do SQLite), FK com `cascadeOnDelete` protegida por `canBeDeleted()` na aplicação.
- Códigos HTTP: 201 ao criar, 204 ao apagar, 422 nas regras, 409 quando o estado atual impede, 403 por papel.
- Autorização por Gates (`gerir`) em `AppServiceProvider` e `can:gerir` nas rotas.
- Testes: 392 no total, todos a passar; a Manutenção está coberta no modelo, na API e na Web.
- A seguir: página de detalhe, e impedir sobreposições também ao nível da base de dados.
