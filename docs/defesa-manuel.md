# Defesa individual — Manuel (Interface Web)

Rascunho de preparação para 18-12-2026. Ficheiro pessoal: decide se entra no repositório.

## 1. Antes da defesa

```
php artisan migrate:fresh --seed
npm run build
php artisan serve
```

Contas do seeder: `testuser` (utilizador), `gestor`, `admin`. A palavra-passe está em `database/seeders/DatabaseSeeder.php`. Os dados são relativos a `now()`, por isso correr o seed no próprio dia.

## 2. Demonstração (5 a 7 minutos)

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

## 3. Onde está cada coisa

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
| Testes | `tests/Feature/Web/`, `tests/Feature/NavigationTest.php`, `tests/Feature/Auth/` |

## 4. Perguntas prováveis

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
Os mesmos Form Requests da API (`StoreEquipamentoRequest`, `UpdateUserRequest`...). Exceção: a regra "não mudar o estado de equipamento emprestado ou em manutenção" está no controlador da API, por isso repeti-a no controlador Web.

**Responsividade?**
Tailwind com breakpoints `sm`/`md`/`lg`; menu lateral em ecrã pequeno; tabelas dentro de `overflow-x-auto`. Testado a 375 px sem deslocamento horizontal da página.

**Proteção CSRF e XSS?**
Todos os formulários têm `@csrf`; Blade escapa `{{ }}` por omissão (nunca usei `{!! !!}` com dados do utilizador). Os pedidos DELETE e PATCH usam `@method`.

**Como testaram?**
Testes de funcionalidade em `tests/Feature/Web` (46): cada página por papel, as ações, os erros das regras e o 403. A suite completa passa em SQLite e em MariaDB.

**O que faria a seguir?**
Tabelas como cartões em telemóvel; apagar e editar utilizadores na Web; levar para o modelo as regras de datas do levantamento e a regra do estado do equipamento (ver secção 7 do relatório).
