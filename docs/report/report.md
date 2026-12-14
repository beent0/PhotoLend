**Universidade dos Açores**

Faculdade de Ciências e Tecnologia

Departamento de Informática

Licenciatura em Informática, 3.º ano

Programação Web, 2026/2027

Docente: Nádia Medeiros

Entrega 2 (Camada de Negócio + Interface), 11-12-2026

# PhotoLend — Plataforma de Partilha de Equipamentos de Fotografia e Vídeo

Autores: Manuel Santos, Yuri Moreira, João Bento

## Índice

1. Âmbito e contexto
2. Análise do problema
3. Requisitos
4. Modelo de domínio
5. Modelo da base de dados
6. Estados
7. Principais decisões de implementação
8. Interface Web
9. API RESTful
10. Testes
11. Contribuição de cada elemento

Anexo A — Documentação da API

---

## 1. Âmbito e contexto

O projeto consiste numa aplicação Web para gestão e partilha de equipamentos de fotografia e videografia. O enquadramento é de empréstimo institucional (consulta, reserva, empréstimo, devolução e indisponibilidades). A aplicação é desenvolvida em PHP e Laravel, com MySQL (MariaDB em XAMPP) e Eloquent ORM, e inclui uma interface Web e uma API RESTful (enunciado, secções 1 a 4).

Esta entrega acrescenta à Entrega 1 (camada de dados) a camada de negócio, a interface Web e a API.

## 2. Análise do problema

O domínio resume-se a uma pergunta: quem (User) pediu o quê (Equipamento), quando (Reserva) e o que aconteceu depois (Empréstimo e Devolução). A Categoria organiza o catálogo e a Manutenção explica porque é que um equipamento fica indisponível.

Pontos que o problema exige resolver:

- Consultar e pesquisar equipamentos e verificar a sua disponibilidade num intervalo de datas.
- Reservar um ou mais equipamentos para um período, sem conflitos com outras reservas aprovadas nem com manutenções.
- Acompanhar o ciclo reserva, aprovação, levantamento (empréstimo) e devolução, incluindo atrasos.
- Atribuir responsabilidades diferentes a três tipos de utilizador.
- Apresentar dashboards para o utilizador e para a gestão.

### Exemplos de utilização

1. **Reservar para um fim de semana.** O utilizador abre o `/catalogo`, indica a sexta às 18:00 e a segunda às 09:00, e só vê o equipamento livre nesse período. Escolhe uma câmara e uma lente, preenche a nova reserva e submete. `Reserva::book()` verifica as regras RN01 e RN02 e a reserva fica `pendente`; o utilizador pode cancelá-la enquanto não for levantada.
2. **Aprovar, entregar e receber com dano.** O gestor abre `/gestao/reservas`, aprova a reserva (`aprovada`) e, quando o utilizador chega, regista o levantamento em `/gestao/emprestimos`: `Reserva::pickUp()` cria o empréstimo e o equipamento passa a `emprestado`. No fim, o gestor regista a devolução com o estado final `danificado`: `Emprestimo::registerReturn()` cria a devolução e o equipamento passa a `manutencao`, até o gestor terminar a manutenção.
3. **Preparar o catálogo.** O administrador cria a categoria "Lentes" em `/admin/categorias` e depois um equipamento dessa categoria em `/admin/equipamentos/criar`, com número de série, marca, modelo e fotografias. O equipamento fica `disponivel` e aparece no catálogo de todos.

## 3. Requisitos

Numeração e texto copiados da Entrega 1. A coluna "Estado" indica o que existe no código à data de redação; **implementado** significa que existe e tem teste ou rota. Nenhum requisito ficou como parcial ou por encontrar.

### 3.1 Tipos de utilizador

Três papéis, guardados no campo `role` da tabela `users` (enum `App\Enums\Role`: `utilizador`, `gestor`, `administrador`):

- **Utilizador:** pessoa que consulta e pede equipamento.
- **Gestor:** funcionário que trata de aprovar reservas, entrega e recebe equipamento, regista manutenções.
- **Administrador:** gere o catálogo (categorias e equipamentos) e os utilizadores, e tem acesso total.

### 3.2 Requisitos funcionais

| Id | Requisito | Estado | Onde no código |
|---|---|---|---|
| RF01 | Registar-se, iniciar e terminar sessão. | implementado | Web: `/register`, `/login` e terminar sessão (Breeze, `routes/auth.php`); API: `POST /api/login`, `POST /api/logout` |
| RF02 | Consultar o catálogo de equipamentos e pesquisar por nome, marca ou categoria. | implementado | Web: `/catalogo` (`CatalogoController::index`, pesquisa e filtros em direto); API: `GET /api/equipamentos` (`?search=`, `?category_id=`) |
| RF03 | Ver o estado de cada equipamento e verificar a disponibilidade para um intervalo de datas. | implementado | `Equipamento::isAvailable()`; Web: `/catalogo?inicio=&fim=` e `/catalogo/{equipamento}` (explica porque não está livre); API: `GET /api/equipamentos?inicio=&fim=` e `?state=` |
| RF04 | Criar uma reserva escolhendo um ou mais equipamentos e o período. | implementado | `Reserva::book()`; Web: `GET /reservas/criar` e `POST /reservas`; API: `POST /api/reservas` |
| RF05 | Consultar as suas reservas e o respetivo estado, e cancelar reservas ainda não levantadas. | implementado | `Reserva::cancel()`; Web: `GET /reservas` e `DELETE /reservas/{reserva}`; API: `GET /api/reservas`, `DELETE /api/reservas/{id}` (cancela) |
| RF06 | Consultar o histórico dos seus empréstimos e devoluções. | implementado | Web: `/historico` (`HistoricoController`); a API não tem um endpoint só do histórico do utilizador (`GET /api/emprestimos` e `/api/devolucoes` são da gestão) |
| RF07 | Ver o seu dashboard, com reservas ativas, próximas devoluções e histórico. | implementado | Web: `/dashboard` (`DashboardController`: `Reserva::scopeActive()`, `Emprestimo::scopeOngoing()` e as últimas 5 devoluções); só Web |
| RF08 | Ver todas as reservas e aprová-las ou recusá-las. | implementado | `Reserva::approve()`, `refuse()`; Web: `/gestao/reservas`, `POST /gestao/reservas/{reserva}/aprovar` e `/recusar`; API: `POST /api/reservas/{id}/aprovar` e `/recusar` |
| RF09 | Registar o levantamento de uma reserva aprovada (cria o empréstimo). | implementado | `Reserva::pickUp()`; Web: `/gestao/emprestimos` e `POST /gestao/emprestimos`; API: `POST /api/emprestimos` |
| RF10 | Registar a devolução, indicando data e estado final do material. | implementado | `Emprestimo::registerReturn()`; Web: `POST /gestao/emprestimos/{emprestimo}/devolucao`; API: `POST /api/devolucoes` |
| RF11 | Registar períodos de manutenção, o que torna o equipamento indisponível nesse intervalo. | implementado | `Equipamento::startMaintenance()`, `Manutencao::finish()`; Web: `/gestao/manutencoes` (listar, criar, editar, terminar, apagar); API: `/api/manutencoes` (agendar, corrigir, terminar, apagar) |
| RF12 | Ver o dashboard de gestão: equipamentos por estado, empréstimos em curso e atrasos. | implementado | `Equipamento::countByState()`, `Emprestimo::scopeOngoing()`, `scopeOverdue()`; Web: `/gestao/painel` (`PainelController`); API: `GET /api/emprestimos?em_curso=1` e `?atrasados=1` |
| RF13 | Gerir categorias (criar, listar, editar, apagar). | implementado | Web: `/admin/categorias` (`CategoriaController`); API: `/api/categorias` (CRUD, escrita só administrador) |
| RF14 | Gerir equipamentos (criar, listar, editar, apagar). | implementado | Web: `/admin/equipamentos/criar`, `/admin/equipamentos/{id}/editar`, gravar e apagar; a lista é o `/catalogo`; API: `/api/equipamentos` (CRUD, escrita só administrador) |
| RF15 | Gerir utilizadores e atribuir-lhes papéis. | implementado | Web: `/admin/utilizadores` (listar e mudar o papel); API: `/api/users` (CRUD, só administrador). Criar e apagar utilizadores só pela API |
| RF16 | Disponibilizar uma API RESTful com operações CRUD sobre os recursos. | implementado | `routes/api.php` e `docs/api.md`. CRUD completo em `categorias`, `equipamentos`, `users` e `manutencoes` (em `manutencoes`, só `PATCH` para atualizar e só se apaga o que ainda não começou). `reservas`: criar, listar, ver, cancelar (`DELETE`), aprovar e recusar. `emprestimos` e `devolucoes`: criar, listar e ver, pois são registos do que aconteceu e não se editam nem se apagam. Ver secção 9 |

A tabela reflete o código em 14-12-2026.

O RF16 não está definido na Entrega 1, embora o RNF13 lhe faça referência. Vem do enunciado (secção 2), que pede uma API RESTful com operações CRUD sobre os recursos.

### 3.3 Regras de negócio

| Id | Regra | Estado | Onde no código |
|---|---|---|---|
| RN01 | Um equipamento não pode estar em duas reservas aprovadas com períodos sobrepostos. | implementado | `Equipamento::hasApprovedReservationBetween()`, usado por `isAvailable()`, `Reserva::book()`, `approve()` |
| RN02 | Um equipamento em manutenção não pode ser reservado nesse período. | implementado | `Equipamento::hasMaintenanceBetween()` |
| RN03 | A data de fim de uma reserva não pode ser anterior à data de início. | implementado (mais estrita) | `Reserva::book()`; CHECK `end_date > start_date`. Ver nota abaixo |
| RN04 | Só uma reserva aprovada pode originar um empréstimo, e cada reserva origina no máximo um. | implementado | `Reserva::pickUp()`; chave única `emprestimos.reservation_id` |
| RN05 | Cada empréstimo termina numa devolução. | implementado | `Emprestimo::registerReturn()`; chave única `devolucoes.loan_id` (no máximo uma). A base de dados não obriga a que exista |
| RN06 | Ao registar a devolução, o estado do equipamento volta a "disponível", ou passa a "manutenção" se vier danificado. | implementado | `Emprestimo::registerReturn()` |
| RN07 | Um empréstimo cuja devolução prevista já passou e que não tem devolução é considerado em atraso. | implementado | `Emprestimo::scopeOverdue()` |

Nota sobre RN03: a Entrega 1 diz "não anterior", ou seja, permitiria `fim = início`. O código exige `fim > início` (período vazio rejeitado) e rejeita reservas que começam no passado (nota 028). Isto é uma alteração em relação à Entrega 1.

### 3.4 Requisitos não funcionais

| Id | Requisito | Estado | Nota |
|---|---|---|---|
| RNF01 | Aplicação em PHP e Laravel, com MySQL e Eloquent. | implementado | `.env.example` usa `DB_CONNECTION=mysql` (nota 017) |
| RNF02 | Base de dados gerida exclusivamente por migrations, com Factories e Seeders. | implementado | `database/migrations/`, `database/factories/`, `database/seeders/` |
| RNF03 | Interface responsiva e consistente. | implementado | Breakpoints do Tailwind; testada a 375 px sem deslocamento horizontal da página (#41, nota 040, `docs/testes-manuais.md`, capturas `screenshots/mobile-*.jpg`) |
| RNF04 | Controlo de acesso por roles. | implementado | Gates (`Gate::define` em `AppServiceProvider`) e middleware `can:` nas rotas Web e API; `Gate::authorize` / `Gate::allowIf` para o dono da reserva |
| RNF05 | Trabalho colaborativo registado numa ferramenta de gestão e no GitHub. | implementado | Repositório https://github.com/beent0/PhotoLend com 62 issues e 66 pull requests (em regra uma por issue), os quadros GitHub Projects "PhotoLend" (59 itens) e "MainKan" (62 itens), GitHub Actions com Pint e testes (nota 006) e notas de alterações em `obsidianOrganization/Changes`. Ver secção 11 |
| RNF06 | Tráfego cifrado sobre HTTPS. | fora de âmbito | Implantação; trabalho futuro |
| RNF07 | Rate-limiting da API (60 pedidos/min por IP). | implementado | `AppServiceProvider` (limiters `api` e `login`), `docs/api.md` |
| RNF08 | Palavras-passe guardadas com hash. | implementado | Cast `hashed` no `User` |
| RNF09 | Tempo de resposta inferior a 500 ms. | fora de âmbito | Não medido; trabalho futuro |
| RNF10 | Backups diários automatizados. | fora de âmbito | Trabalho futuro |
| RNF11 | Disponibilidade de 99,9%. | fora de âmbito | Trabalho futuro |
| RNF12 | Acessibilidade WCAG 2.1 AA. | fora de âmbito (parcial) | Não houve auditoria WCAG 2.1 AA. A Web tem rótulos nos campos, `role="alert"` nos avisos de erro e `role="status"` nas mensagens de sucesso, `aria-label` e `aria-current` no menu, `aria-hidden` nos ícones e texto `sr-only` para leitores de ecrã. O diálogo de confirmação (`role="alertdialog"`, `aria-modal`) começa com o foco em "Voltar", fecha com Escape, mantém o Tab lá dentro e devolve o foco ao botão (nota 040) |
| RNF13 | Documentação da API. | implementado | `docs/api.md` cobre todos os endpoints (Anexo A) |
| RNF14 | Suporte de 50 utilizadores em simultâneo (RNF15 na Entrega 1). | fora de âmbito | Não medido; trabalho futuro |

"Fora de âmbito" segue a lista "Out of scope for P2" no plano do grupo em `obsidianOrganization/`. Na Entrega 1 a numeração salta do RNF13 para o RNF15 (não existe RNF14). Aqui o antigo RNF15 passou a RNF14, para a numeração ser contínua; o conteúdo não mudou.

Os requisitos RNF06, RNF09, RNF10, RNF11 e RNF14 (e o RNF12 na sua totalidade) ficam fora de âmbito. Dizem respeito à implantação e à operação (HTTPS, tempo de resposta, cópias de segurança, disponibilidade, utilizadores em simultâneo) ou a uma auditoria formal de acessibilidade. O enunciado (secções 2 e 4) não os pede, e não se podem demonstrar num projeto local em XAMPP. Ficam como trabalho futuro.

## 4. Modelo de domínio

Entidades da Entrega 1:

| Entidade | Papel no domínio | Tabela |
|---|---|---|
| User | Pessoa que usa o sistema, com um papel associado | `users` |
| Categoria | Tipo de equipamento (câmaras, lentes, iluminação, áudio...) | `categorias` |
| Equipamento | Unidade física que se empresta | `equipamentos` |
| Reserva | Pedido de um utilizador para um período | `reservas` |
| Empréstimo | Levantamento efetivo do material reservado | `emprestimos` |
| Devolução | Entrega do material no fim do empréstimo | `devolucoes` |
| Manutenção | Período em que um equipamento não pode ser usado | `manutencoes` |
| Reserva_Equipamento | Tabela de ligação entre reservas e equipamentos | `reserva_equipamento` |

Um equipamento representa uma unidade física, identificada por número de série. Duas câmaras iguais são dois registos.

Relações (Entrega 1, secção 4), confirmadas nas migrations e nos modelos:

- User 1 — 0..* Reserva (`reservas.user_id`).
- Categoria 1 — 0..* Equipamento (`equipamentos.category_id`).
- Reserva 1 — 1..* Reserva_Equipamento; Equipamento 1 — 0..* Reserva_Equipamento (relação N:N entre reservas e equipamentos).
- Reserva 1 — 0..1 Empréstimo (`emprestimos.reservation_id`, único).
- Empréstimo 1 — 0..1 Devolução (`devolucoes.loan_id`, único).
- Equipamento 1 — 0..* Manutenção (`manutencoes.equipment_id`).
- Acrescentada na implementação: User 1 — 0..* Empréstimo através de `emprestimos.manager_id` (o gestor que regista o levantamento). A Entrega 1 não a descreve. Modelo: `User::emprestimosRegistados()`, `Emprestimo::manager()`.

A regra "uma reserva inclui, no mínimo, um equipamento" (1..*) é garantida por `Reserva::book()`, não pela base de dados.

Diagrama do modelo de domínio (Mermaid: [diagrams/dominio.md](diagrams/dominio.md)):

![Modelo de domínio](diagrams/dominio.png)

Alterações em relação ao diagrama da Entrega 1: `due_date` removido (a data limite do empréstimo é `reservas.end_date`); datas `dateTime`; acrescentado `emprestimos.manager_id`; acrescentada a tabela `equipamento_imagens` (fotografias do equipamento, nota 040).

## 5. Modelo da base de dados

Diagrama ER (Mermaid: [diagrams/er.md](diagrams/er.md)):

![Diagrama ER](diagrams/er.png)

Todas as chaves primárias têm nomes próprios (`user_id`, `category_id`, ...), não `id`. Chaves estrangeiras com `ON DELETE CASCADE`. Todas as tabelas têm `created_at` e `updated_at` (nullable), exceto indicação em contrário.

### 5.1 `users`

| Coluna | Tipo | Nulo | Chave / notas |
|---|---|---|---|
| user_id | bigint unsigned | não | PK, auto-incremento |
| username | varchar(255) | não | único |
| email | varchar(255) | não | único |
| email_verified_at | timestamp | sim | |
| password | varchar(255) | não | hash |
| role | varchar(255) | não | por omissão `utilizador` |
| remember_token | varchar(100) | sim | |

### 5.2 `categorias`

| Coluna | Tipo | Nulo | Chave / notas |
|---|---|---|---|
| category_id | bigint unsigned | não | PK |
| category_name | varchar(255) | não | |
| description | text | sim | |

### 5.3 `equipamentos`

| Coluna | Tipo | Nulo | Chave / notas |
|---|---|---|---|
| equipment_id | bigint unsigned | não | PK |
| category_id | bigint unsigned | não | FK para `categorias.category_id`, CASCADE |
| serial_number | varchar(255) | não | único |
| brand | varchar(255) | não | |
| model | varchar(255) | não | |
| state | varchar(255) | não | por omissão `disponivel` |
| description | text | sim | |

### 5.4 `reservas`

| Coluna | Tipo | Nulo | Chave / notas |
|---|---|---|---|
| reservation_id | bigint unsigned | não | PK |
| user_id | bigint unsigned | não | FK para `users.user_id`, CASCADE |
| start_date | datetime | não | |
| end_date | datetime | não | |
| state | varchar(255) | não | por omissão `pendente` |
| observations | text | sim | |

CHECK `chk_reservas_dates`: `end_date > start_date`. Só criado em MySQL/MariaDB (em SQLite não existe; a validação na aplicação é obrigatória). Criado com `>=` na migration inicial e alterado para `>` pela migration `2026_12_08_000000_require_end_after_start.php`.

### 5.5 `reserva_equipamento` (tabela de ligação)

| Coluna | Tipo | Nulo | Chave / notas |
|---|---|---|---|
| reservation_id | bigint unsigned | não | PK composta, FK para `reservas.reservation_id`, CASCADE |
| equipment_id | bigint unsigned | não | PK composta, FK para `equipamentos.equipment_id`, CASCADE |

### 5.6 `emprestimos`

| Coluna | Tipo | Nulo | Chave / notas |
|---|---|---|---|
| loan_id | bigint unsigned | não | PK |
| reservation_id | bigint unsigned | não | FK para `reservas.reservation_id`, CASCADE, único |
| manager_id | bigint unsigned | não | FK para `users.user_id`, CASCADE |
| picked_up_at | datetime | não | |

### 5.7 `devolucoes`

| Coluna | Tipo | Nulo | Chave / notas |
|---|---|---|---|
| return_id | bigint unsigned | não | PK |
| loan_id | bigint unsigned | não | FK para `emprestimos.loan_id`, CASCADE, único |
| returned_at | datetime | não | |
| final_state | varchar(255) | não | `bom`, `danificado` ou `incompleto` (validado na aplicação) |
| observations | text | sim | |

### 5.8 `manutencoes`

| Coluna | Tipo | Nulo | Chave / notas |
|---|---|---|---|
| maintenance_id | bigint unsigned | não | PK |
| equipment_id | bigint unsigned | não | FK para `equipamentos.equipment_id`, CASCADE |
| start_date | datetime | não | |
| end_date | datetime | sim | `NULL` = manutenção sem data de fim |
| motive | text | não | |

CHECK `chk_manutencoes_dates`: `end_date IS NULL OR end_date > start_date`. Só em MySQL/MariaDB.

### 5.9 `equipamento_imagens`

Acrescentada na Entrega 2 (migration `2026_12_14_000000_create_equipamento_imagens_table.php`, nota 040).

| Coluna | Tipo | Nulo | Chave / notas |
|---|---|---|---|
| image_id | bigint unsigned | não | PK |
| equipment_id | bigint unsigned | não | FK para `equipamentos.equipment_id`, CASCADE |
| path | varchar(255) | não | caminho do ficheiro no disco público |
| position | smallint unsigned | não | por omissão 0; a de posição 0 é a capa |

### 5.10 Tabelas do framework

`password_reset_tokens`, `sessions` (migration de `users`) e `personal_access_tokens` (Sanctum, tokens da API) são geradas pelo Laravel e não fazem parte do modelo de domínio.

## 6. Estados

Valores guardados como texto (`varchar`); as listas abaixo são validadas na aplicação.

| Entidade | Campo | Valores usados |
|---|---|---|
| Equipamento | `state` | `disponivel`, `emprestado`, `manutencao`, `inativo` |
| Reserva | `state` | `pendente`, `aprovada`, `recusada`, `cancelada` |
| Devolução | `final_state` | `bom`, `danificado`, `incompleto` |

Fluxos principais:

- Reserva: `pendente` para `aprovada` (`approve()`) ou `recusada` (`refuse()`); `pendente` ou `aprovada` para `cancelada` (`cancel()`).
- Equipamento: `disponivel` para `emprestado` ao levantamento (`pickUp()`); na devolução volta a `disponivel`, ou vai para `manutencao` se `danificado` (`incompleto` liberta como `bom`, nota 025); `manutencao` para `disponivel` quando a manutenção termina (`Manutencao::finish()`).

Estados definidos na Entrega 1 mas **não usados**:

- Equipamento `reservado`: não se guarda; a indisponibilidade por reserva resulta da regra de disponibilidade (`isAvailable()`), pois os valores de estado ainda estavam em aberto no issue #3 (nota 014).
- Reserva `levantada` e `concluida`: não são usados. Depois do levantamento a reserva fica `aprovada` e a linha em `emprestimos` indica que foi levantada (nota 024); depois da devolução fica `aprovada` e a linha em `devolucoes` indica que foi devolvida (nota 025).

Períodos: meio-abertos `[início, fim)`. Dois períodos sobrepõem-se quando `a.início < b.fim` e `b.início < a.fim`; períodos que apenas se tocam não colidem (issue #4, nota 020). Um período vazio (`fim = início`) é rejeitado (issue #88, nota 028).

## 7. Principais decisões de implementação

### 7.1 Modelo de datas

- Todas as datas são `dateTime` na base de dados e `datetime` (Carbon) nos modelos, através do método `casts()`. A Entrega 1 usava `date` e `due_date`; o `due_date` foi removido e a data limite de um empréstimo é `reservas.end_date` (notas 003, 010, 028).
- O fuso horário da aplicação é `Atlantic/Azores` (`config/app.php`). A Web mostra as datas como `dd/mm/aaaa hh:mm` e os campos usam `datetime-local`, com precisão ao minuto (nota 040).
- Uma reserva tem de ter `fim > início` e não pode começar no passado (nota 028).

### 7.2 Regra de sobreposição

- Os períodos são meio-abertos `[início, fim)`. Dois períodos sobrepõem-se quando `a.início < b.fim` e `b.início < a.fim`; períodos que apenas se tocam (o fim de um é o início do outro) não colidem (issue #4, nota 020).
- A regra está em `Equipamento::hasApprovedReservationBetween()` (RN01) e `hasMaintenanceBetween()` (RN02), usadas por `isAvailable()`, `Reserva::book()` e `approve()`. Só contam reservas aprovadas; as pendentes não bloqueiam, e só se verifica de novo ao aprovar.
- Uma devolução liberta o equipamento; um empréstimo em atraso e não devolvido continua a bloquear o equipamento, mesmo para períodos futuros (nota 020).
- `approve()` e `pickUp()` não comparam as datas com a data atual: uma reserva pendente pode ser aprovada depois do fim do período e uma aprovada pode ser levantada antes do início. A Web só avisa o gestor (nota 040).

### 7.3 Papéis e autorização

- Papéis num enum (`Role`), sem hierarquia: cada Gate lista os papéis que passam, e o administrador é listado onde o gestor passa (notas 005, 015).
- Autorização com Gates, como na ficha 6 da unidade curricular e no projeto de referência (nota 041). Em `AppServiceProvider` estão `reservar` (só o utilizador), `gerir` (gestor e administrador), `administrar` (só o administrador) e `aceder-reserva` (o dono da reserva, o gestor ou o administrador).
- As rotas Web e API usam o middleware `can:` com estes Gates. Quem pode aprovar, recusar ou levantar fica na rota (`can:gerir`); o dono da reserva é verificado no controlador com `Gate::authorize('aceder-reserva', $reserva)` na API e `Gate::allowIf` na Web (onde só o dono cancela) (notas 022 a 024, 041).
- `Gate::defaultDenialResponse` dá a mesma mensagem em português em todos os 403: "Não tem permissão para aceder a este recurso." (nota 041).
- `role` fora do `$fillable` para que um formulário ou payload da API não possa atribuir papéis (nota 016).
- O menu e a interface usam os mesmos Gates (`@can('reservar')`, `$user->can(...)`), por isso a regra está num só sítio.

### 7.4 Regras de negócio nos modelos

- As regras estão nos modelos Eloquent (`Reserva`, `Equipamento`, `Emprestimo`, `Manutencao`) e são chamadas tanto pela Web como pela API, para não duplicar código (o plano do grupo em `obsidianOrganization/`; notas 019, 021).
- Validação por guard clauses, com mensagens em português, que lançam `ValidationException`; a Web volta atrás com o erro e a API responde 422 (notas 021 a 026).
- Consultas de dashboard nos modelos (`scopeActive()`, `scopeOngoing()`, `scopeOverdue()`, `countByState()`), não numa camada de serviços (nota 019).
- Os modelos usam a propriedade `$fillable` e o método `casts()`, como o projeto de referência da unidade curricular (nota 041).
- Chaves primárias personalizadas, com chaves explícitas em todas as relações (nota 012).
- Apagar bloqueado (409) para categorias com equipamentos e para utilizadores com histórico, porque as chaves estrangeiras são `CASCADE` (notas 008, 009).

### 7.5 Interface Web

- Interface com Laravel Breeze (Blade + Tailwind 3); menu e rotas por papel (notas 011, 015).
- Os controladores Web só chamam os modelos. Os formulários deixam a `ValidationException` do modelo voltar à página com a mensagem junto ao campo; as ações de um clique (aprovar, cancelar, terminar) usam `WebController::executar()`, que a transforma numa mensagem de erro a vermelho (nota 040).
- As páginas de administração usam os mesmos Form Requests da API, para a Web e a API aceitarem os mesmos dados (nota 040).
- A regra "não mudar o estado de um equipamento `emprestado` ou `manutencao`" está no controlador da API e não no modelo, por isso `Admin\EquipamentoController::update()` na Web repete-a. É uma exceção à regra de não duplicar (nota 040).
- Só o utilizador reserva: o gestor e o administrador aprovam e registam levantamentos e devoluções, e para eles o `/dashboard` leva ao painel de gestão (nota 040).
- O catálogo é a única lista de equipamentos (a página de listagem de administração foi removida) e a nova reserva começa no catálogo. O administrador edita e apaga a partir dele (nota 040).
- As fotografias de equipamento ficam no disco `public` (`php artisan storage:link`) e na tabela `equipamento_imagens` (nota 040).
- Mensagens de sucesso são notificações temporárias (toasts), que só confirmam o que o utilizador fez; os erros ficam num aviso vermelho fixo no topo (`role="alert"`), porque a ação não aconteceu e o utilizador tem de ler porquê (nota 040).
- Caixa de confirmação própria em vez do `confirm()` do navegador, com foco no "Voltar" (nota 040).
- Filtros em direto nas listas, com fragmentos Blade (`fragmentIf`) devolvidos a pedidos Ajax; sem JavaScript o formulário continua a funcionar (nota 040).
- URLs em português com `Route::resourceVerbs` (`/criar` e `/editar`) (nota 040).

### 7.6 API, base de dados e organização

- Autenticação da API com Laravel Sanctum (token Bearer); rate limiting de 60 pedidos/min por IP e 5 tentativas/min no login (nota 004; `docs/api.md`). As decisões de detalhe da API estão na secção 9.
- O login da API aceita o email ou o username e dá a mesma mensagem para utilizador inexistente e palavra-passe errada, para não revelar que contas existem; o logout apaga só o token do pedido, e os outros dispositivos mantêm a sessão (nota 032).
- As respostas JSON passam por API Resources, um por modelo (`app/Http/Resources`), para o formato ser igual em todos os endpoints e nunca devolver a palavra-passe (notas 030, 031).
- Rotas da API explícitas, uma linha por endpoint e sem `apiResource`, para se ver em `routes/api.php` que operações existem e que papel acede a cada uma (notas 030 a 037).
- Base de dados MySQL/MariaDB (XAMPP) por omissão (nota 017); testes e CI em SQLite em memória; as restrições CHECK só existem em MySQL/MariaDB (notas 017, 027, 028). A migration de alteração das CHECK usa `DROP CONSTRAINT` por compatibilidade com MariaDB 10.4 (nota 028).
- Dados de demonstração relativos a `now()` e contas `testuser`, `gestor`, `admin` (palavra-passe `password`) com `php artisan migrate:fresh --seed` (nota 014).
- Divisão do trabalho por camada (base de dados e negócio; Web; API) (o plano do grupo em `obsidianOrganization/`), e cada membro é dono de um recurso de ponta a ponta para a defesa (nota 042; secção 11).

## 8. Interface Web

A interface Web usa Laravel Breeze (Blade, Tailwind CSS 3 e Alpine.js) e está toda em português (`lang/pt_PT.json`, `lang/pt_PT/validation.php`). Os controladores Web (`app/Http/Controllers/Web`) não repetem regras de negócio: chamam os métodos dos modelos (`Reserva::book()`, `approve()`, `refuse()`, `cancel()`, `pickUp()`, `Emprestimo::registerReturn()`, `Equipamento::startMaintenance()`, `Manutencao::finish()`...). Quando uma regra falha, o modelo lança `ValidationException` e a página volta ao formulário com a mensagem junto ao campo, ou mostra-a num aviso vermelho no topo, no caso dos botões de ação (aprovar, cancelar, terminar). As páginas de administração usam os mesmos Form Requests da API, por isso a Web e a API aceitam os mesmos dados.

### 8.1 Estrutura e navegação

Um único layout (`layouts/app.blade.php`) com menu por papel (nota 015). O utilizador vê Painel, Catálogo, Minhas reservas e Histórico. O gestor tem também o menu Gestão, e o administrador tem ainda o menu Administração. As rotas estão protegidas por Gates e pelo middleware `can:` (`can:gerir` e `can:administrar`); um papel sem acesso recebe 403.

| Papel | Página | Rota | Requisito |
|---|---|---|---|
| Visitante | Página inicial, registo, início de sessão | `/`, `/register`, `/login` | RF01 |
| Utilizador | Painel | `/dashboard` | RF07 |
| Utilizador | Catálogo com pesquisa, filtros e período | `/catalogo` | RF02, RF03 |
| Utilizador | Detalhe e verificação de disponibilidade | `/catalogo/{id}` | RF03 |
| Utilizador | Nova reserva | `/reservas/criar` | RF04 |
| Utilizador | Minhas reservas (cancelar) | `/reservas` | RF05 |
| Utilizador | Histórico de empréstimos e devoluções | `/historico` | RF06 |
| Gestor | Painel de gestão | `/gestao/painel` | RF12 |
| Gestor | Reservas (aprovar, recusar) | `/gestao/reservas` | RF08 |
| Gestor | Levantamentos e devoluções | `/gestao/emprestimos` | RF09, RF10 |
| Gestor | Manutenções | `/gestao/manutencoes` | RF11 |
| Administrador | Categorias | `/admin/categorias` | RF13 |
| Administrador | Equipamentos: listar no catálogo, criar, editar e apagar | `/catalogo`, `/admin/equipamentos/criar`, `/admin/equipamentos/{id}/editar` | RF14 |
| Administrador | Utilizadores (mudar papel) | `/admin/utilizadores` | RF15 |

### 8.2 Utilizador

- **Painel:** contadores (reservas ativas, à espera de aprovação, por devolver, em atraso), próximas devoluções com as atrasadas a vermelho, reservas ativas e últimas devoluções.
- **Catálogo:** pesquisa por marca, modelo, número de série ou categoria; filtros por categoria e estado; um período opcional mostra só o equipamento livre do início ao fim (`Equipamento::isAvailable()`). O equipamento inativo não aparece ao utilizador.
- **Disponibilidade:** a página de cada equipamento verifica um período e explica porque não está livre (reserva aprovada ou empréstimo por devolver, manutenção, inativo), e lista os períodos já ocupados. Se estiver livre, o botão "Reservar neste período" abre a nova reserva já preenchida.
- **Nova reserva:** um ou mais equipamentos (agrupados por categoria), início, fim e observações. A reserva fica pendente.
- **Minhas reservas:** filtro por estado; o botão Cancelar só aparece onde `cancel()` o permite.
- **Histórico:** levantamento, data limite, data de devolução, estado final e situação (em curso, em atraso, devolvido, devolvido com atraso).

### 8.3 Gestor

- **Reservas:** separadores por estado com contagem (por omissão, as pendentes), pesquisa por utilizador, botões Aprovar e Recusar. Aviso quando o período de uma reserva pendente já começou.
- **Levantamentos e devoluções:** reservas aprovadas por levantar, empréstimos por devolver (com os dias de atraso) e últimas devoluções. A devolução pede o estado final (bom, danificado, incompleto) e observações; "danificado" envia o equipamento para manutenção.
- **Manutenções:** listar (em curso, agendadas, terminadas), criar, editar motivo e data de fim, terminar, e apagar só as que ainda não começaram.
- **Painel de gestão:** equipamento por estado, reservas por aprovar e por levantar, empréstimos em curso e em atraso, e os utilizadores com mais reservas.

### 8.4 Administrador

- **Categorias e equipamentos:** listar, criar, editar e apagar. O equipamento é gerido a partir do catálogo, que para o administrador tem "Novo equipamento" e, em cada cartão, "Editar" e "Apagar"; o formulário aceita fotografias PNG/JPEG, ordenáveis, e a primeira é a capa. Não se apagam categorias com equipamentos nem equipamento com histórico. O estado de um equipamento emprestado ou em manutenção não se muda à mão.
- **Utilizadores:** pesquisa e filtro por papel; mudar o papel (o administrador não pode retirar o papel à própria conta).

### 8.5 Validação, datas e responsividade

- Mensagens de validação em português, junto ao campo, com os valores escritos mantidos (`old()`); as mensagens de sucesso aparecem numa notificação no canto inferior direito, e as de erro num aviso vermelho no topo da página (`role="alert"`), porque a ação não aconteceu.
- Datas mostradas como `dd/mm/aaaa hh:mm`, no fuso horário da aplicação; os campos de data usam `datetime-local`.
- Em ecrãs pequenos (375 px) o menu passa a menu lateral e não há deslocamento horizontal da página; as tabelas largas deslizam dentro do próprio cartão.
- Componentes Blade reutilizáveis: `x-estado`, `x-data-hora`, `x-tabela`, `x-cartao`, `x-botao-acao`, entre outros; `App\View\Estado` dá o nome e a cor de cada estado.
- 69 testes de funcionalidade em `tests/Feature/Web` (páginas e ações por papel, erros das regras de negócio, 403 para o papel errado, mensagens em português), além dos testes de autenticação e navegação (`tests/Feature/Auth`, `NavigationTest`).

### 8.6 Capturas de ecrã

![Página inicial](screenshots/inicio.jpg)

![Início de sessão](screenshots/login.jpg)

![Registo](screenshots/register.jpg)

![Painel do utilizador](screenshots/dashboard-utilizador.jpg)

![Catálogo e pesquisa](screenshots/catalogo.jpg)

![Verificação de disponibilidade](screenshots/disponibilidade.jpg)

![Nova reserva](screenshots/reserva-criar.jpg)

![Minhas reservas](screenshots/reservas-minhas.jpg)

![Histórico](screenshots/historico.jpg)

![Painel de gestão](screenshots/gestao-painel.jpg)

![Aprovar e recusar reservas](screenshots/gestao-reservas.jpg)

![Levantamento e devolução](screenshots/gestao-emprestimos.jpg)

![Manutenções](screenshots/gestao-manutencoes.jpg)

![Administração: categorias](screenshots/admin-categorias.jpg)

![Administração: equipamento gerido a partir do catálogo](screenshots/admin-equipamentos.jpg)

![Administração: utilizadores](screenshots/admin-utilizadores.jpg)

![Mensagens de validação](screenshots/validacao.jpg)

![Catálogo em ecrã pequeno (375 px)](screenshots/mobile-catalogo.jpg)

![Menu em ecrã pequeno (375 px)](screenshots/mobile-menu.jpg)

### 8.7 Limitações

- Não há página Web para apagar utilizadores nem para editar os dados de outro utilizador (só o papel).
- Em telemóvel, as tabelas deslizam na horizontal em vez de passarem a cartões.
- O levantamento e a aprovação não verificam as datas no modelo; a página só avisa o gestor (ver secção 7).

## 9. API RESTful

A documentação completa, endpoint a endpoint, com campos, exemplos e erros, está no Anexo A (`docs/api.md` no repositório).

A API é REST, devolve JSON e está em `routes/api.php` (prefixo `/api`). O utilizador faz `POST /api/login`, recebe um token (Laravel Sanctum) e envia-o em todos os outros pedidos no cabeçalho `Authorization: Bearer <token>`. O acesso depende do papel (RNF04): `utilizador`, `gestor` e `administrador`.

### Recursos

| Recurso | Quem acede | Operações | Requisitos |
|---|---|---|---|
| `categorias` | qualquer utilizador autenticado lê; só o administrador escreve | listar, ver, criar, atualizar, apagar | RF13 |
| `equipamentos` | qualquer utilizador autenticado lê; só o administrador escreve | listar (pesquisa por texto, categoria, estado e disponibilidade num intervalo), ver, criar, atualizar, apagar | RF02, RF03, RF14 |
| `reservas` | o utilizador vê e cria as suas; o gestor e o administrador veem todas | listar, ver, criar, cancelar, aprovar, recusar | RF04, RF05, RF08 |
| `emprestimos` | gestor e administrador | listar, ver, registar o levantamento | RF09 |
| `devolucoes` | gestor e administrador | listar, ver, registar a devolução | RF10 |
| `manutencoes` | gestor e administrador | listar, ver, agendar, corrigir o motivo ou o fim, terminar, apagar (só se ainda não começou) | RF11 |
| `users` | administrador | listar, ver, criar, atualizar (incluindo o papel), apagar | RF15 |
| `/login`, `/me`, `/logout` | qualquer pessoa (login) ou utilizador autenticado | iniciar sessão, ver o próprio utilizador, terminar sessão | RF01 |

### Decisões

#### Arquitetura
- **As regras de negócio estão nos modelos**, e não nos controladores: `Reserva::book()`, `approve()`, `refuse()`, `cancel()`, `pickUp()`, `Emprestimo::registerReturn()`, `Equipamento::startMaintenance()` e `Manutencao::finish()`. A Web e a API chamam o mesmo código, por isso não há regras duplicadas. O controlador só trata do pedido e da resposta.
- **Rotas explícitas**, uma linha por endpoint e sem `apiResource`. Em `routes/api.php` vê-se que operações existem e que papel acede a cada uma.
- **As respostas JSON passam por API Resources**, um por modelo (`app/Http/Resources`), para o formato ser igual em todos os endpoints e nunca devolver a palavra-passe.
- **A validação tem duas partes.** O Form Request verifica o formato dos campos (obrigatório, tipo, tamanho, único, existe). As regras do domínio (equipamento disponível, fim depois do início, estado que permite a operação) estão no modelo e, se falharem, a API responde `422` com a mensagem no campo certo. As páginas de administração da Web usam os mesmos Form Requests, por isso a Web e a API aceitam os mesmos dados.

#### Autenticação
- **Laravel Sanctum com token Bearer.** A Web usa sessão (Breeze) e a API usa tokens, sobre a mesma tabela `users` e os mesmos papéis.
- **O login aceita o email ou o username.** O username só tem letras, dígitos, `-` e `_`, sem `@`, por isso nunca se confunde com um email.
- **A mesma mensagem ("Credenciais inválidas.") para utilizador inexistente e palavra-passe errada**, para não revelar que contas existem.
- **O logout apaga só o token do pedido**; os outros dispositivos mantêm a sessão. Cada token tem o nome do dispositivo (`device_name`, ou `api` por omissão).

#### Autorização
- **Autorização com Gates** (RNF04), definidos em `AppServiceProvider`: `gerir` (gestor e administrador), `administrar` (só administrador) e `aceder-reserva` (o dono da reserva, o gestor ou o administrador). Uma recusa dá `403` com a mensagem "Não tem permissão para aceder a este recurso.".
- **Três níveis de rotas:** pública (só `/login`), qualquer utilizador autenticado (`auth:sanctum`) e protegida por um Gate (`can:gerir` ou `can:administrar`). O papel exigido vê-se em `routes/api.php`.
- **A regra do dono fica no controlador:** ver ou cancelar uma reserva chama `Gate::authorize('aceder-reserva', $reserva)`, porque depende da reserva e não só do papel; a reserva de outro utilizador dá `403`.
- **O utilizador não vê equipamento `inativo`** (`cannot('gerir')`): a lista não o mostra e o detalhe responde `404`, como se não existisse. Da mesma forma, a lista de reservas só mostra as suas.
- **O papel (`role`) está fora do `$fillable`:** nenhum pedido o consegue atribuir; só o administrador o altera em `/users`.

#### Operações que existem
- **Uma reserva cancela-se e não se apaga:** `DELETE /reservas/{id}` passa-a a `cancelada` e devolve `200` com a reserva. Não há `PUT` nem `PATCH`: para mudar, cancela-se e reserva-se de novo.
- **Empréstimos e devoluções são histórico:** só se listam, consultam e registam; não se editam nem se apagam (`405`).
- **Numa manutenção só se corrigem o motivo e o fim** (`PATCH`, sem `PUT`). Termina-se com `/terminar` e só se apaga se ainda não começou, para não perder o histórico do equipamento.
- **O cliente não escolhe o dono nem o estado:** a reserva é sempre do utilizador autenticado e começa `pendente` (o `user_id` e o `state` enviados são ignorados). No equipamento, o administrador só escolhe `disponivel` ou `inativo`; `emprestado` e `manutencao` vêm do levantamento e da manutenção, e o estado não muda enquanto o equipamento está emprestado ou em manutenção (`422`).

#### Integridade dos dados
- **Apagar é recusado com `409`** numa categoria com equipamento, num equipamento com reservas ou manutenções e num utilizador com reservas ou empréstimos: as chaves estrangeiras são `CASCADE` e o histórico perdia-se.
- **O administrador não se pode apagar nem retirar a si próprio o papel de administrador**, por isso existe sempre pelo menos um administrador.
- **Uma palavra-passe nova revoga todos os tokens do utilizador**, exceto o do próprio pedido quando é o administrador a mudar a sua.
- **Ao apagar um utilizador, os tokens são apagados na mesma transação**, porque a tabela de tokens não tem chave estrangeira para `users`.
- **Ao apagar um equipamento, as fotos também são apagadas:** a base de dados remove as linhas de `equipamento_imagens` (cascade) e o modelo remove os ficheiros. Isto vale para a Web e para a API.

#### Respostas
- **As listas são paginadas** (15 por página, `?per_page=` até 100), exceto a das categorias, que são poucas.
- **Cada recurso tem filtros próprios** (`search`, `category_id`, `state`, `inicio` e `fim`, `em_curso`, `atrasados`, `final_state`, `equipment_id`, `role`), também validados: um filtro inválido dá `422`.
- **As categorias são ordenadas sem acentos**, em PHP, porque o SQLite punha "Áudio" depois de "Z".
- **Códigos usados:** 200, 201, 204, 401, 403, 404, 409, 422 e 429, com as mensagens de erro em português. O texto tem de ser UTF-8 válido (regra `ValidUtf8`), senão `422`.
- **As fotos dos equipamentos não estão na API.** São uma funcionalidade da interface Web (#38); a API trata dos dados do catálogo.

#### Segurança
- **Rate limiting (RNF07):** 60 pedidos por minuto por IP em toda a API e, no `/login`, 5 tentativas por minuto por login e IP, contra a adivinhação de palavras-passe.
- **Palavras-passe guardadas com hash** (cast `hashed`, RNF08) e nunca devolvidas.

#### Documentação e testes
- **`docs/api.md` documenta cada endpoint** e entra no PDF como Anexo A, por isso há uma só cópia.
- **Testes de feature por recurso** em `tests/Feature/Api`, com pedidos HTTP reais e um utilizador de cada papel (ver "Testes" abaixo), e CI no GitHub Actions em cada pull request.

### Exemplo

Um utilizador reserva um equipamento que já está reservado nesse período (RN01):

```
POST /api/reservas
{"equipamentos":[1],"start_date":"2026-12-20 10:00:00","end_date":"2026-12-22 10:00:00"}

422
{"message":"O equipamento Canon R5 (SN-0001) não está disponível nesse período.",
 "errors":{"equipamentos":["O equipamento Canon R5 (SN-0001) não está disponível nesse período."]}}
```

Com um equipamento livre, a resposta é `201` com a reserva em estado `pendente`.

### Testes

Cada recurso tem um ficheiro de testes em `tests/Feature/Api/` (autenticação, categorias, equipamentos, reservas, empréstimos, devoluções, manutenções e users). Os testes fazem pedidos HTTP reais à API com um utilizador de cada papel e verificam o código e o JSON da resposta, incluindo os casos de acesso recusado (`401` e `403`) e de validação (`422`). Correm no GitHub Actions em cada pull request. Não foi criada uma coleção Postman: os testes e o `docs/api.md` cobrem todos os endpoints.

## 10. Testes

Executar a suite (SQLite em memória, por omissão em `phpunit.xml`):

```
php artisan test
```

Executar em MariaDB/MySQL (necessário para testar as restrições CHECK), com uma base de dados `photolend_test` criada:

```
DB_CONNECTION=mysql DB_DATABASE=photolend_test php artisan test
```

Existem 39 ficheiros `*Test.php` em `tests/` (`tests/Feature`, `tests/Feature/Api`, `tests/Feature/Auth`, `tests/Unit`). Cobrem, entre outros, as regras RN01 a RN07 (`BusinessRulesTest.php`), disponibilidade, reservas, levantamento, devolução, manutenção, Gates, factories, seeders e todos os recursos da API (um ficheiro por recurso em `tests/Feature/Api`, ver secção 9). A CI corre no GitHub Actions (nota 006).

Última execução (14-12-2026): 392 testes, 1629 asserções, todos a passar (SQLite em memória).

## 11. Contribuição de cada elemento

Divisão por camada (tabela "Who does what" no plano do grupo em `obsidianOrganization/`):

| Elemento | Camada | Responsabilidade planeada | Contribuição concreta |
|---|---|---|---|
| João Bento | Base de dados e lógica de negócio | Migrations, modelos, relações, factories, seeders, papéis, regras de negócio RN01 a RN07 partilhadas por Web e API | Migrations a partir do modelo de domínio e correção das colunas de data (notas 001 a 003; PR #1, #2); modelos, relações e papéis do `User` (#6 a #9; PR #68, #70, #74); MySQL por omissão (#5, PR #75); factories (#11, PR #71) e seeders (#12, PR #72); consultas de atrasos e de dashboard (#21, #22; PR #77, #78); regras de negócio RN01 a RN07: disponibilidade, criar, aprovar e recusar, cancelar, levantamento, devolução e manutenção (#14 a #20; PR #79 a #86); testes das regras (#23, PR #87); períodos vazios ou no passado e correção para MariaDB (#88; PR #89, #90); esqueleto do relatório e diagrama ER (#91, PR #92); Gates e estilo dos modelos (#125, PR #127); notas de defesa (#55, PR #128) |
| Manuel Santos | Interface Web | Ecrãs de autenticação, layout, vistas Blade, controladores Web, dashboards, Tailwind | Autenticação Web com Breeze, registo e login por username ou email (#24, PR #69); layout e menu por papel (#25, PR #73); todas as páginas Web do utilizador, do gestor e do administrador, validação em português e verificação em telemóvel (#26 a #40); testes em `tests/Feature/Web`; secção 8 deste relatório (#58, PR #121); guia de testes manuais (#41, PR #120); contribuição e notas de defesa (#60, #55; PR #122, #123). Páginas Web: PR #105 a #119. |
| Yuri Moreira | API | CRUD da API REST para cada recurso, autenticação da API, rate limiting, documentação da API | Sanctum, login por token e limites de pedidos (nota 004; PR #62); middleware de papéis, entretanto substituído pelos Gates (#13, nota 005; PR #63); CI com Pint e testes no GitHub Actions (nota 006; PR #64); testes de casos limite da autenticação (nota 007; PR #65); API de categorias, users, equipamentos, reservas, empréstimos, devoluções e manutenções (#43 a #51; PR #66, #67, #93 a #100); testes da API (#54; PR #102); documentação da API em `docs/api.md` e fecho dos issues da API (#44, #53, #54; PR #101); secção 9 deste relatório e decisões da API (#59; PR #103, #104, #126) |

O trabalho foi dividido por camada, como indica a tabela acima. Como o enunciado pede que cada aluno seja responsável pela implementação completa de pelo menos um recurso, da base de dados à Web e à API, com os respetivos métodos CRUD, cada elemento é também responsável por um recurso ponta a ponta, que apresenta na defesa individual (notas em `docs/defesa-joao.md`, `docs/defesa-manuel.md` e `docs/defesa-yuri.md`):

| Aluno | Recurso ponta a ponta | Base de dados | Web | API |
|---|---|---|---|---|
| João Bento | Manutenção | `manutencoes` (migrations `create_manutencoes_table`, `require_end_after_start`), `Manutencao`, factory e seeders | `Web/Gestao/ManutencaoController` e `resources/views/gestao/manutencoes/` | `Api/ManutencaoController`, `ManutencaoResource`, rotas `/api/manutencoes` |
| Manuel Santos | Equipamento (com fotografias) | `equipamentos` e `equipamento_imagens`, `Equipamento`, `EquipamentoImagem`, serviço `ImagensEquipamento` | `Web/Admin/EquipamentoController`, `CatalogoController`, `resources/views/admin/equipamentos/` e `catalogo/` | `Api/EquipamentoController`, `EquipamentoResource`, rotas `/api/equipamentos` |
| Yuri Moreira | Categoria | `categorias`, `Categoria`, factory e seeder | `Web/Admin/CategoriaController` e `resources/views/admin/categorias/` | `Api/CategoriaController`, `CategoriaResource`, rotas `/api/categorias` |

O trabalho foi registado no repositório https://github.com/beent0/PhotoLend (issues, pull requests, quadros GitHub Projects e GitHub Actions) e em notas de alterações; ver o RNF05 na secção 3.4. Os números de issue e de pull request da tabela acima são os do repositório.

## Anexo A — Documentação da API

Este anexo reproduz o ficheiro `docs/api.md` do repositório, que documenta cada endpoint da API (RNF13). Está escrito em inglês, como é habitual na documentação técnica de APIs; as mensagens de erro devolvidas pela API estão em português.
