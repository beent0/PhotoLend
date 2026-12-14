# Defesa individual — Manuel Santos (Interface Web + recurso Equipamento ponta a ponta)

Rascunho de preparação para 18-12-2026.

Divisão do grupo: o João fez a base de dados e as regras de negócio; eu a Web; o Yuri a API. O enunciado pede que cada aluno seja responsável por um recurso completo (base de dados, Web e API, com CRUD). O meu recurso é o **Equipamento** (`equipamentos`, com as fotografias em `equipamento_imagens`): o catálogo, as páginas de administração e as fotos. Os outros: João, Manutenção; Yuri, Categoria.

## 1. Antes da defesa

```
php artisan migrate:fresh --seed
npm run build
php artisan serve
```

Contas do seeder: `testuser` (utilizador), `gestor`, `admin`. A palavra-passe é `password` para todas (`UserFactory`, usada em `database/seeders/DatabaseSeeder.php`). Os dados são relativos a `now()`, por isso correr o seed no próprio dia. As fotografias ficam no disco `public`: se o catálogo não mostrar imagens depois de as enviar, correr `php artisan storage:link` uma vez.

Para a parte da API do Equipamento, obter o token do administrador (o campo chama-se `login`; o login tem limite de 5 tentativas por minuto, por isso pedir os tokens logo no início):

```
curl -s -X POST http://localhost:8000/api/login -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"login":"admin","password":"password"}'
```

A resposta traz `token`. Guardar `A=<token do admin>` e `G=<token do gestor>` (repetir com `"login":"gestor"`). Os pedidos seguintes levam `-H "Accept: application/json" -H "Content-Type: application/json" -H "Authorization: Bearer $A"`.

Ver a linha na base de dados (alternativa ao phpMyAdmin):

```
php artisan tinker --execute='App\Models\Equipamento::latest("equipment_id")->first()->toArray()'
```

## 2. Recurso ponta a ponta: Equipamento

Um equipamento é uma peça do catálogo (câmara, lente, luz, microfone) com número de série único, estado (`disponivel`, `emprestado`, `manutencao`, `inativo`), categoria e até 10 fotografias (a primeira é a capa). Só o administrador escreve (RF14); qualquer utilizador autenticado lê (o utilizador não vê os inativos). Um equipamento com reservas ou manutenções não se apaga.

| Camada | Ficheiro | O que mostrar |
|---|---|---|
| Migration | `database/migrations/2026_11_04_230244_create_equipamentos_table.php` (14-23) | `id('equipment_id')`; FK `category_id` com `constrained('categorias', 'category_id')->cascadeOnDelete()`; `serial_number` `unique`; `state` `string` com `default('disponivel')`; `description` `text` anulável. |
| Migration (fotos) | `database/migrations/2026_12_14_000000_create_equipamento_imagens_table.php` (15-23) | `image_id`; FK `equipment_id` com `cascadeOnDelete`; `path`; `position` `unsignedSmallInteger` (0 = capa); índice em (`equipment_id`, `position`). |
| Modelo | `app/Models/Equipamento.php` | `$fillable` (27-34); `booted()` apaga a pasta das fotos quando o equipamento é apagado (36-40); `countByState()` (47-54); relações `imagens()` (154), `categoria()` (167), `reservas()` (175), `manutencoes()` (183). |
| Regras no modelo | `Equipamento::isAvailable()` (91-105) | RN01 e RN02: inativo nunca está disponível; `hasApprovedReservationBetween()` (60-73) e `hasMaintenanceBetween()` (78-86). Períodos `[início, fim)`. |
| Regras no modelo | `Equipamento::canBeDeleted()` (144-147) | Sem reservas nem manutenções. Senão "Não é possível apagar um equipamento com reservas ou manutenções." |
| Modelo (fotos) | `app/Models/EquipamentoImagem.php` | `$fillable` (`path`, `position`); ao apagar a linha apaga o ficheiro (`booted()`); `url()`. |
| Serviço das fotos | `app/Services/ImagensEquipamento.php` | `regras()` (máximo 10 imagens, PNG ou JPEG, até 2 MB cada), `mensagens()` em português, `guardar()` (ordem, remoção e gravação numa transação). O formulário envia `imagens[]` e `ordem[]` com entradas `e:<id>` (já guardada) ou `n:<índice>` (nova); a primeira da ordem é a capa; uma guardada que não vem na ordem é removida. |
| Factory | `database/factories/EquipamentoFactory.php` | `Categoria::factory()`, série `fake()->unique()->bothify('SN-####-????')`, estado `disponivel`. |
| Seeder | `database/seeders/EquipamentoSeeder.php` | 12 equipamentos em 4 categorias; um inativo ("660 LED panel") e uma manutenção passada na A7 IV. |
| Form Request | `app/Http/Requests/StoreEquipamentoRequest.php` (24-35) e `UpdateEquipamentoRequest.php` (24-37) | `category_id` existe, `serial_number` único (no Update `ignore` do próprio), `state` só `disponivel` ou `inativo` (o `emprestado` e o `manutencao` vêm dos fluxos de levantamento e manutenção). Partilhados pela Web e pela API. |
| Web (rotas) | `routes/web.php` (63-65 e 28-29) | `admin.equipamentos.{create,store,edit,update,destroy}` dentro de `can:administrar`; a lista e o detalhe são `catalogo.index` e `catalogo.show` (qualquer utilizador autenticado). `GET /admin/equipamentos` redireciona para o catálogo. |
| Web (controladores) | `app/Http/Controllers/Web/Admin/EquipamentoController.php` (16-79) e `CatalogoController.php` | Admin: `create`, `store`, `edit`, `update`, `destroy` (com o aviso quando tem histórico). Catálogo: `index` (pesquisa, filtros, período, paginação de 12) e `show` (estado no período, reservas e manutenções ocupadas, fotos). |
| Web (vistas) | `resources/views/admin/equipamentos/form.blade.php`, `resources/views/catalogo/{index,show}.blade.php` | Formulário com `enctype="multipart/form-data"` e fotos que se arrastam e reordenam (Alpine, `imagensEquipamento`); botões Editar e Apagar só para o administrador. |
| API (rotas) | `routes/api.php` (33-36 leitura, 105-112 escrita) | Leitura para qualquer utilizador autenticado; `POST`, `PUT`, `PATCH` e `DELETE` dentro de `can:administrar`. |
| API (controlador) | `app/Http/Controllers/Api/EquipamentoController.php` (15-129) | `index` com `search`, `category_id`, `state`, `inicio`+`fim` (usa `isAvailable()`) e paginação; `show` (404 para inativo ao utilizador); `store` (201); `update` (422 se muda o estado de emprestado ou em manutenção); `destroy` (204 ou 409). |
| API Resource | `app/Http/Resources/EquipamentoResource.php` | Campos do equipamento e `categoria` só quando carregada (`whenLoaded`). Não inclui as fotos. |
| Gate | `app/Providers/AppServiceProvider.php` (`administrar`, `gerir`) | Escrita: `can:administrar`. O filtro dos inativos usa `$user->cannot('gerir')` na Web e na API. |
| Testes | `tests/Feature/Api/EquipamentoTest.php` (21), `tests/Feature/Web/AdminPagesTest.php` (88-215: criar, validar, estado, histórico, catálogo), `tests/Feature/Web/EquipamentoImagensTest.php` (9), `tests/Feature/AvailabilityTest.php` (10) | API, páginas de administração, fotos e disponibilidade. |

### CRUD

| Operação | Web (rota) | API (método + URL) | Regra / validação |
|---|---|---|---|
| Criar | `GET /admin/equipamentos/criar`, `POST /admin/equipamentos` (`admin.equipamentos.store`) | `POST /api/equipamentos` (201) | `StoreEquipamentoRequest`: categoria existe, série única ("Já existe um equipamento com este número de série."), estado `disponivel` ou `inativo`. Na Web, mais as fotos (`ImagensEquipamento::validar`). |
| Ler (lista) | `GET /catalogo` (`catalogo.index`) | `GET /api/equipamentos?search=&category_id=&state=&inicio=&fim=&per_page=` | Utilizador não vê inativos. O período usa `isAvailable()` (RN01, RN02). |
| Ler (um) | `GET /catalogo/{id}` (`catalogo.show`) | `GET /api/equipamentos/{id}` | Inativo: 404 para o utilizador. A página Web mostra períodos ocupados e fotos; a API não devolve fotos. |
| Atualizar | `GET /admin/equipamentos/{id}/editar`, `PUT /admin/equipamentos/{id}` | `PUT` ou `PATCH /api/equipamentos/{id}` (200) | `UpdateEquipamentoRequest`. Emprestado ou em manutenção: o estado não muda ("Não é possível alterar o estado de um equipamento emprestado ou em manutenção."), os outros campos sim. Fotos só na Web. |
| Apagar | `DELETE /admin/equipamentos/{id}` | `DELETE /api/equipamentos/{id}` (204) | `canBeDeleted()`: com reservas ou manutenções, aviso na Web e 409 na API. As fotos desaparecem com o equipamento (FK em cascata e ficheiros removidos em `booted()`). |

## 3. Demonstração (7 a 8 minutos)

**A. Equipamento ponta a ponta (cerca de 5 minutos)**

1. **Web, `admin`**, Catálogo → "Novo equipamento": enviar sem número de série (erro em português) e com o número de série de outro equipamento ("Já existe um equipamento com este número de série."), com os campos mantidos. Criar com 2 fotos PNG/JPEG, arrastar a segunda para o início → a capa no catálogo muda. Editar: remover uma foto e mudar a descrição. Num equipamento emprestado tentar mudar o estado → erro; mudar a descrição → grava. Apagar o equipamento novo (sem histórico) → apagado e a pasta `storage/app/public/equipamentos/<id>` desaparece; tentar apagar um com reservas → aviso, sugere marcar como inativo.
2. **API com curl** (admin):
   - Criar (201):
     `curl -s -X POST http://localhost:8000/api/equipamentos -H "Accept: application/json" -H "Content-Type: application/json" -H "Authorization: Bearer $A" -d '{"category_id":1,"serial_number":"DEMO-001","brand":"Canon","model":"R7","description":"Demo"}'`
   - 422 com mensagem em português: repetir o mesmo pedido → `"Já existe um equipamento com este número de série."` em `errors.serial_number`.
   - 403 com o papel errado: o mesmo `POST` com `Bearer $G` → `{"message":"Não tem permissão para aceder a este recurso."}`.
   - `GET /api/equipamentos?search=Canon` e `GET /api/equipamentos?inicio=2027-03-01&fim=2027-03-03` (só os livres); `PATCH /api/equipamentos/<id>` com `{"description":"Demo editada"}`; `DELETE` → 204; `DELETE` de um com reservas → 409.
3. **Base de dados:** `php artisan tinker --execute='App\Models\Equipamento::latest("equipment_id")->first()->toArray()'` (ou phpMyAdmin) e, para as fotos, `App\Models\EquipamentoImagem::all()` ou a tabela `equipamento_imagens`: `equipment_id`, `path`, `position`.

**B. A minha camada: Interface Web (cerca de 3 minutos)**

1. **Visitante:** página inicial → registo (mostrar um erro de validação em português).
2. **Utilizador (`testuser`):**
   - Painel: contadores e próximas devoluções.
   - Catálogo: pesquisar "Canon"; filtrar por período e mostrar que só fica o equipamento livre.
   - Detalhe de um equipamento emprestado: verificar um período ocupado e mostrar o motivo.
   - Nova reserva com um equipamento ocupado → erro da regra RN01 no formulário, com os campos mantidos. Corrigir e criar.
   - Minhas reservas: cancelar a nova reserva pendente.
3. **Gestor (`gestor`):**
   - Reservas: aprovar uma pendente.
   - Levantamentos e devoluções: registar um levantamento; registar uma devolução "danificado" → o equipamento passa a manutenção.
   - Manutenções: criar uma manutenção sobre uma reserva aprovada → erro RN02; terminar a manutenção.
   - Painel de gestão: equipamento por estado e empréstimos em atraso.
4. **Administrador (`admin`):** categoria com nome repetido → erro; equipamento emprestado → estado bloqueado; mudar o papel de um utilizador; tentar retirar o próprio papel → erro.
5. **Telemóvel:** DevTools a 375 px → menu lateral e tabela a deslizar dentro do cartão.

## 4. Onde está cada coisa

| O quê | Ficheiro |
|---|---|
| Rotas e papéis | `routes/web.php` (middleware `can:gerir`, `can:administrar`; Gates em `AppServiceProvider`) |
| Controladores do utilizador | `app/Http/Controllers/Web/{Catalogo,Reserva,Historico,Dashboard}Controller.php` |
| Controladores do gestor | `app/Http/Controllers/Web/Gestao/` |
| Controladores do administrador | `app/Http/Controllers/Web/Admin/` |
| Tratamento comum dos erros das regras | `app/Http/Controllers/Web/WebController.php` (`executar()`) |
| Nome e cor dos estados | `app/View/Estado.php`, componente `x-estado` |
| Layout e menu | `resources/views/layouts/app.blade.php`, `layouts/navigation.blade.php` |
| Componentes | `resources/views/components/` |
| Mensagens em português | `lang/pt_PT.json`, `lang/pt_PT/validation.php` |
| Equipamento (admin e fotos) | `app/Http/Controllers/Web/Admin/EquipamentoController.php`, `app/Services/ImagensEquipamento.php`, `resources/views/admin/equipamentos/form.blade.php` |
| Equipamento (catálogo) | `app/Http/Controllers/Web/CatalogoController.php`, `resources/views/catalogo/` |
| Equipamento (modelo, base de dados, API) | `app/Models/Equipamento.php`, `app/Models/EquipamentoImagem.php`, `database/migrations/`, `app/Http/Controllers/Api/EquipamentoController.php`, `app/Http/Resources/EquipamentoResource.php` |
| Testes | `tests/Feature/Web/` (69), `tests/Feature/Api/EquipamentoTest.php`, `tests/Feature/NavigationTest.php`, `tests/Feature/Auth/` (25) |

## 5. Perguntas prováveis

**Porque é que os controladores Web não têm as regras de negócio?**
Porque estão nos modelos (`Reserva::book()`, `approve()`, `pickUp()`...), e a Web e a API chamam os mesmos métodos. Assim a regra existe uma só vez e a API e a Web nunca se contradizem.

**Como é que um erro de uma regra chega ao ecrã?**
O modelo lança `ValidationException` com a mensagem em português. Num formulário, o Laravel volta à página anterior com o erro no campo e os valores mantidos (`old()`). Nos botões de ação, `WebController::executar()` apanha a exceção e põe a mensagem num aviso vermelho (`session('error')`).

**Como funciona o controlo de acesso?**
Gates definidos em `AppServiceProvider` (`reservar`, `gerir`, `administrar`, `aceder-reserva`) e middleware `can:` nas rotas (`can:gerir`, `can:administrar`); o menu só mostra o que o papel pode abrir. Cancelar uma reserva é verificado no controlador com `Gate::allowIf` (só o dono): outro utilizador recebe 403. `role` não está no `$fillable`, por isso só muda pela página de utilizadores.

**Como se verifica a disponibilidade?**
`Equipamento::isAvailable($inicio, $fim)`: não pode estar inativo, nem ter reserva aprovada sem devolução que se sobreponha, nem manutenção nesse período. Os períodos são `[início, fim)`, por isso uma reserva que acaba às 10:00 não choca com outra que começa às 10:00.

**Porque é que um empréstimo em atraso aparece em vermelho?**
`Emprestimo::scopeOverdue()`: a data de fim da reserva já passou e não há devolução. É a mesma consulta no painel do utilizador, no painel de gestão e na lista de empréstimos.

**Como evitaram N+1 consultas?**
`with()` nas relações (`reserva.equipamentos`, `user`, `devolucao`), `withCount()` para contagens, e `countByState()` chamado uma vez por página.

**Validação nos formulários de administração?**
Os mesmos Form Requests da API (`StoreEquipamentoRequest`, `UpdateUserRequest`...). Exceção: a regra "não mudar o estado de equipamento emprestado ou em manutenção" está no controlador da API (`Api/EquipamentoController::update`), por isso repeti-a no controlador Web. A melhoria seria passá-la para o modelo.

**Responsividade?**
Tailwind com breakpoints `sm`/`md`/`lg`; menu lateral em ecrã pequeno; tabelas dentro de `overflow-x-auto`. Testado a 375 px sem deslocamento horizontal da página.

**Proteção CSRF e XSS?**
Todos os formulários têm `@csrf`; Blade escapa `{{ }}` por omissão (nunca usei `{!! !!}` com dados do utilizador). Os pedidos DELETE e PATCH usam `@method`.

**Como testaram?**
Testes de funcionalidade em `tests/Feature/Web` (69): cada página por papel, as ações, os erros das regras, as fotos e o 403. A suite completa tem 392 testes e passa (SQLite em memória, como configurado em `phpunit.xml`).

**O que faria a seguir?**
Tabelas como cartões em telemóvel; apagar e editar utilizadores na Web; levar para o modelo as regras de datas do levantamento e a regra do estado do equipamento (ver secção 7 do relatório).

**Como é a tabela `equipamentos` e porque `cascadeOnDelete` na categoria?**
Chave `equipment_id`, FK `category_id`, `serial_number` único, `state` com valor por omissão `disponivel`. A FK tem `cascadeOnDelete`, por isso apagar uma categoria apagaria o equipamento; a aplicação impede-o com `Categoria::canBeDeleted()`. Com o mesmo cuidado, `Equipamento::canBeDeleted()` impede apagar equipamento com reservas ou manutenções (a história fica).

**Porque é que o `state` é uma `string` e não há CHECK?**
Os estados válidos são validados nos Form Requests (`disponivel`, `inativo`) e nos fluxos (`emprestado` no levantamento, `manutencao` na manutenção ou na devolução danificada). Uma CHECK ou um enum na base de dados seria uma segunda defesa; é uma melhoria possível.

**Como se guardam as fotografias e porque numa tabela à parte?**
`equipamento_imagens` (`image_id`, `equipment_id` com `cascadeOnDelete`, `path`, `position`): um equipamento tem várias fotos e a posição 0 é a capa. Os ficheiros estão no disco `public` em `equipamentos/<id>/`. A linha e o ficheiro desaparecem juntos: a FK apaga as linhas e os `booted()` de `Equipamento` e de `EquipamentoImagem` apagam os ficheiros.

**Para que serve o serviço `ImagensEquipamento`?**
Tira a lógica das fotos do controlador: validação (PNG ou JPEG, até 2 MB, no máximo 10), ordem final (`ordem[]` com `e:<id>` e `n:<índice>`), remoção das que saíram da ordem e gravação, tudo numa `DB::transaction`. Sem JavaScript não há `ordem[]`: as guardadas mantêm a ordem e as novas vão para o fim.

**As fotos também se enviam pela API?**
Não. A API de equipamento só trata os dados (e `EquipamentoResource` não devolve fotos); as fotos só existem na Web. É uma diferença entre as duas interfaces que assumo.

**Como é que `Equipamento::isAvailable()` entra no recurso?**
É usada pelo catálogo Web (verificar um período), pelo filtro `inicio`/`fim` da API, e por `Reserva::book()` e `approve()`. Tem de ser uma só para a Web e a API darem a mesma resposta.

**Porque é que o administrador não pode escolher `emprestado` nem `manutencao`?**
Esses estados são consequência do levantamento e da manutenção. Se o administrador os pudesse pôr à mão, o equipamento ficaria incoerente com as reservas. Por isso o `state` só aceita `disponivel` e `inativo`, e enquanto o equipamento está emprestado ou em manutenção o estado não muda.

**Porque é que `DELETE /api/equipamentos/{id}` dá 409 e a Web dá um aviso?**
O pedido é válido, mas o estado atual não o permite (há histórico). `canBeDeleted()` está no modelo; a API traduz para 409 e a Web para uma mensagem que sugere marcar o equipamento como inativo.

**Como se protege o recurso?**
`can:administrar` nas rotas de escrita (Web e API); a leitura exige apenas autenticação. Um gestor a escrever recebe 403 (mensagem em português). O utilizador não vê equipamento inativo, nem no catálogo nem na API (404 no detalhe).

**Que código HTTP devolve cada caso na API do equipamento?**
201 ao criar, 200 ao atualizar, 204 ao apagar, 401 sem token, 403 com papel errado, 404 se não existe (ou inativo para o utilizador), 409 se tem histórico, 422 se a validação falha. Testes em `tests/Feature/Api/EquipamentoTest.php`.

## 6. O que dizer

- Fiz a interface Web, e o meu recurso ponta a ponta é o Equipamento: tabela `equipamentos` e `equipamento_imagens`, modelo, páginas de administração e catálogo na Web e a API com CRUD.
- A Web e a API usam os mesmos Form Requests e as mesmas regras nos modelos (`isAvailable()`, `canBeDeleted()`), por isso nunca se contradizem; o controlador só traduz o resultado.
- Decisão: um equipamento com histórico não se apaga (marca-se como inativo) e o administrador não escolhe `emprestado` nem `manutencao`, porque esses estados vêm dos fluxos de levantamento e manutenção.
- As fotos têm tabela própria, com FK em cascata, e o serviço `ImagensEquipamento` valida, ordena e grava numa transação; a primeira é a capa.
- A API trata os dados do equipamento e as fotos só existem na Web; os acessos usam Gates (`can:administrar`).
- Testes: 392 no total (69 na Web, 21 na API do equipamento, 9 nas fotos), todos a passar.
- O que faria a seguir: enviar fotos pela API, passar a regra do estado do equipamento do controlador para o modelo, tabelas como cartões em telemóvel.
