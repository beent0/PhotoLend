# PhotoLend — guião de testes manuais (interface Web)

Guião para percorrer à mão todas as páginas e regras da interface Web antes da defesa (18-12-2026).
Cada linha tem um **ID**, os **passos**, o **resultado esperado** (com o texto exato que aparece, quando há) e uma coluna **OK?** para marcar (✔ / ✘ + nota).

Convenções:

- «Texto» entre aspas angulares é um botão, ligação ou etiqueta da página; "texto" entre aspas é uma mensagem mostrada ao utilizador.
- *Flash verde* = **toast** verde no canto inferior direito (sucesso): fecha sozinho ao fim de ~6 s, fica aberto enquanto o rato está por cima e tem um «x». *Flash vermelho* = caixa vermelha no topo da página (regra recusada), que fica até sair da página.
- *Erro no campo* = texto vermelho por baixo do campo do formulário.
- As datas aparecem como `dd/mm/aaaa hh:mm`, na hora dos Açores (`Atlantic/Azores`).
- Onde se diz **DevTools**: F12 → separador *Elements*, clicar duas vezes no atributo para o editar. Serve para contornar a validação do browser (atributo `min`) e testar a regra do servidor.

---

## 0. Preparação

| ID | Passos | Resultado esperado | OK? |
|----|--------|--------------------|-----|
| P01 | Abrir o XAMPP Control Panel e carregar em «Start» no **MySQL**. | MySQL fica verde (porta 3306). Base de dados `photolend` existe (ver em phpMyAdmin, se quiser). | |
| P02 | Num terminal, na pasta `code/PhotoLend`: `npm run build`. | Termina sem erros e cria `public/build/`. (Em alternativa, `npm run dev` num terminal à parte.) | |
| P03 | Noutro terminal, na mesma pasta: `php artisan serve`. | "Server running on [http://127.0.0.1:8000]". | |
| P04 | Abrir http://localhost:8000. | Página inicial do PhotoLend (ver V01). | |
| P05 | Contas de teste: `testuser` (utilizador), `gestor` (gestor) e `admin` (administrador). A palavra-passe das três está no comentário de `database/seeders/DatabaseSeeder.php`. Criar também uma conta nova no teste V05 (anotar aqui o nome: ________ ). | Consegue entrar com as três contas. | |
| P06 | Para testar dois utilizadores ao mesmo tempo, usar uma janela normal e uma janela anónima (sessões separadas). | Duas sessões independentes. | |
| P07 | **Opcional — começar do zero:** `php artisan migrate:fresh --seed`. ⚠️ **Apaga todas as contas e todos os dados** da base `photolend` (incluindo contas e reservas criadas à mão) e volta a criar os dados de exemplo. Só fazer se quiser mesmo perder o que lá está. | Base de dados com os dados do seeder: 3 contas de demonstração + 4 utilizadores, categorias, equipamentos (o «Neewer 660 LED panel» fica **Inativo**) e reservas de exemplo (pendente, aprovada, recusada, cancelada, em curso, em atraso, devolvida bem, devolvida danificada). | |

---

## 1. Visitante e registo

| ID | Passos | Resultado esperado | OK? |
|----|--------|--------------------|-----|
| V01 | Sem sessão iniciada, abrir http://localhost:8000. | Página inicial com «Entrar» e «Criar conta» no topo, «Criar conta» e «Já tenho conta» no corpo, os 4 passos («Escolha», «Reserve», «Levante», «Devolva») e a secção «Para quem é» (Utilizadores, Gestores, Administradores). | |
| V02 | Sem sessão, escrever na barra de endereço http://localhost:8000/catalogo (e também `/reservas`, `/gestao/painel`, `/admin/categorias`). | Redireciona sempre para a página de login. | |
| V03 | Em «Entrar», escrever um utilizador/palavra-passe errados e carregar em «Entrar». | Erro no campo: "Credenciais inválidas." | |
| V04 | Errar o login 6 vezes seguidas com o mesmo nome. | À 6.ª tentativa: "Demasiadas tentativas. Tente novamente dentro de N segundos." | |
| V05 | «Criar conta»: nome de utilizador novo (só letras, números, `-`, `_`), email novo, palavra-passe com 8+ caracteres e a mesma em «Confirmar palavra-passe». Carregar em «Criar conta». | Entra logo e abre o **Painel** com "Olá, <nome>". O menu só tem «Painel», «Catálogo», «Minhas reservas», «Histórico» (sem Gestão nem Administração). | |
| V06 | Registar com o nome `testuser`. | Erro no campo: "Este nome de utilizador já está a ser usado." | |
| V07 | Registar com o email `test@example.com`. | Erro no campo: "Este email já está registado." | |
| V08 | Registar com nome `joao@x` (com `@`). | Erro: "O campo nome de utilizador só pode ter letras, números, hífenes e sublinhados." | |
| V09 | Registar com nome `ab` (2 letras). | Erro: "O campo nome de utilizador tem de ter pelo menos 3 caracteres." | |
| V10 | Registar com palavra-passe `1234567` (7 caracteres). | Erro: "O campo palavra-passe tem de ter pelo menos 8 caracteres." | |
| V11 | Registar com confirmação diferente da palavra-passe. | Erro: "A confirmação do campo palavra-passe não coincide." | |
| V12 | Entrar com o **email** em vez do nome (ex.: `test@example.com`) e depois com o **nome** (`testuser`). | As duas formas funcionam («Email ou nome de utilizador»). | |
| V13 | Com sessão iniciada, voltar a http://localhost:8000. | No topo aparece «Ir para o painel»; no corpo «Ver o catálogo» e «As minhas reservas». | |
| V14 | Menu do utilizador (canto superior direito) → «Terminar sessão». | Volta à página inicial sem sessão. | |

---

## 2. Utilizador (`testuser` ou a conta nova)

### 2.1 Painel

| ID | Passos | Resultado esperado | OK? |
|----|--------|--------------------|-----|
| U01 | Entrar como `testuser` → «Painel». | Título "Olá, testuser", botão «Nova reserva» e 4 números: «Reservas ativas», «À espera de aprovação», «Por devolver», «Em atraso». Cartões «Próximas devoluções», «Reservas ativas» (com «Ver todas») e «Últimas devoluções» (com «Ver histórico»). | |
| U02 | Carregar em «Nova reserva» no Painel. | Abre o **Catálogo** (as reservas começam no catálogo). | |
| U03 | Com a conta nova (sem nada), abrir o Painel. | Mensagens vazias: "Não tem equipamento por devolver.", "Não tem reservas ativas." (+ «Ver o catálogo») e "Ainda não devolveu nenhum equipamento." | |

### 2.2 Catálogo e pesquisa ao vivo

| ID | Passos | Resultado esperado | OK? |
|----|--------|--------------------|-----|
| U04 | «Catálogo». | Cartões com categoria, marca + modelo, "N.º de série …", etiqueta de estado em português (Disponível / Emprestado / Em manutenção), «Detalhes» e «Reservar». 12 por página, com paginação. | |
| U05 | Escrever devagar uma marca no campo «Pesquisar» (ex.: `Canon`), sem carregar em Enter. | Depois de parar de escrever (~0,3 s) aparece "A procurar…" e os resultados mudam **sem recarregar a página**; o URL passa a ter `?search=Canon`. | |
| U06 | Pesquisar por parte do modelo, por um n.º de série e pelo nome de uma categoria. | Cada pesquisa encontra o equipamento certo (pesquisa em marca, modelo, n.º de série e categoria). | |
| U07 | Pesquisar `zzzz`. | "Nenhum equipamento corresponde à pesquisa." | |
| U08 | Escolher uma «Categoria» e depois um «Estado atual». | Resultados filtrados logo ao escolher. No menu «Estado atual» **não existe** a opção «Inativo». | |
| U09 | Com texto na pesquisa, carregar no **×** dentro do campo. | Só a pesquisa é limpa, os resultados atualizam e o cursor fica no campo. O × só aparece quando o campo tem valor. Repetir com os × de «Categoria», «Estado atual», «Início», «Fim». | |
| U10 | Com vários filtros preenchidos, carregar em «Limpar tudo». | Todos os campos vazios e lista completa. | |
| U11 | Em «Disponível entre (opcional)», preencher só o «Início». | Aviso amarelo: "Indique o início e o fim para filtrar pelo período." A lista não é filtrada pelo período. | |
| U12 | Preencher «Início» e «Fim» (fim depois do início, ex.: amanhã 10:00 → amanhã 18:00). | Faixa azul: "N equipamentos disponíveis de dd/mm/aaaa hh:mm a dd/mm/aaaa hh:mm." Só aparece equipamento sem reservas aprovadas nem manutenções nesse período. | |
| U13 | Abrir o calendário do «Fim» depois de escolher o «Início». | Datas/horas antes do início (+1 minuto) estão bloqueadas no calendário. | |
| U14 | Escrever à mão no «Fim» uma data **anterior** ao «Início» (teclado). | Erro vermelho por baixo do «Fim»: "A data de fim tem de ser posterior à data de início." (vem do servidor, sem recarregar). | |
| U15 | Confirmar que o **Neewer 660 LED panel** (inativo no seed) não aparece, nem pesquisando por `Neewer` ou `660`. | Não aparece para o utilizador. | |
| U16 | Como `admin`, abrir o «Catálogo», ver o `equipment_id` do Neewer 660 (passar o rato por «Editar» no cartão: `/admin/equipamentos/<id>/editar`). Voltar a `testuser` e abrir http://localhost:8000/catalogo/<id>. | Página **404** (para o utilizador, um equipamento inativo não existe). | |

### 2.3 Detalhes do equipamento e disponibilidade

| ID | Passos | Resultado esperado | OK? |
|----|--------|--------------------|-----|
| U17 | Num equipamento, «Detalhes». | Caminho «Catálogo / <categoria>», cartão «Detalhes» (Categoria, Marca e modelo, Número de série, Estado atual, Descrição), «Verificar disponibilidade» e «Períodos ocupados». | |
| U18 | Em «Verificar disponibilidade», escolher um período livre e «Verificar». | Caixa verde: "Disponível de … a …." e botão «Reservar neste período». | |
| U19 | Num equipamento com reserva aprovada (ver «Períodos ocupados» → "Reservado"), verificar um período que a apanhe. | Caixa vermelha "Indisponível de … a …." com o motivo: "Já tem uma reserva aprovada (ou um empréstimo por devolver) nesse período." | |
| U20 | Num equipamento com manutenção marcada (ex.: o devolvido danificado do seed, ou um onde o gestor marcou manutenção em G20), verificar um período dentro dela. | Motivo: "Tem uma manutenção marcada nesse período." Em «Períodos ocupados» aparece a linha "Manutenção" (ou "… – sem data de fim"). | |
| U21 | Equipamento sem nada marcado. | "Não há reservas aprovadas nem manutenções marcadas daqui para a frente." | |
| U22 | Equipamento cujo empréstimo está em atraso (cenário do seed «em atraso»). | Em «Períodos ocupados»: "Reservado · ainda não devolvido". | |

### 2.4 Nova reserva

| ID | Passos | Resultado esperado | OK? |
|----|--------|--------------------|-----|
| U23 | Ir a http://localhost:8000/reservas/criar diretamente. | Página «Nova reserva» com "Ainda não escolheu equipamento. Procure no catálogo e carregue em «Reservar»." | |
| U24 | No catálogo, com um período preenchido, carregar em «Reservar» num equipamento. | Abre «Nova reserva» com esse equipamento na lista (marca, modelo, categoria, "N.º …", "Disponível agora") e as datas do catálogo já preenchidas em «Início» e «Fim (devolução)». | |
| U25 | Escrever algo em «Observações» e carregar em «Adicionar equipamento». | Abre o catálogo com a faixa amarela "A juntar equipamento a uma nova reserva (1 escolhido). Carregue em «Adicionar» no que quer juntar." O filtro de período já vem preenchido (só aparece o que está livre). O equipamento escolhido mostra "Na reserva"; os outros têm «Adicionar». | |
| U26 | Carregar em «Adicionar» noutro equipamento. | Volta à «Nova reserva» com **os dois** equipamentos, as **mesmas datas** e as **mesmas observações** que tinha escrito. | |
| U27 | Na faixa amarela do catálogo, carregar em «Voltar à reserva» (sem adicionar). | Volta à reserva com o que já estava escolhido, datas e observações. | |
| U28 | Na reserva com 2 equipamentos, alterar as observações e carregar em «Remover» num deles. | A página recarrega só com o outro equipamento; datas e observações mantêm-se. | |
| U29 | Remover o último equipamento e carregar em «Pedir reserva». | Erro na secção Equipamento: "Selecione pelo menos um equipamento." | |
| U30 | Abrir o calendário do «Início». | Datas/horas no passado estão bloqueadas (mínimo = agora). No «Fim», o mínimo segue o início (+1 minuto). | |
| U31 | **Início no passado (regra do servidor):** DevTools → apagar o atributo `min` do campo `start_date`; escolher ontem; fim depois; «Pedir reserva». | Erro no campo Início: "A data de início não pode ser no passado." O equipamento escolhido continua na lista. | |
| U32 | **Fim antes do início:** DevTools → apagar o `min` do `end_date`; pôr fim antes do início; «Pedir reserva». | Erro no campo Fim: "A data de fim tem de ser posterior à data de início." | |
| U33 | Preencher tudo bem (início daqui a 1 h, fim amanhã) e «Pedir reserva». | Vai para «Minhas reservas» com flash verde: "Reserva criada. Fica pendente até um gestor a aprovar." A reserva aparece com estado «Pendente». | |
| U34 | **RN01 — sobreposição com reserva aprovada:** escolher (sem filtro de período, via «Reservar» no catálogo) um equipamento que já tem reserva **aprovada** (ver «Períodos ocupados»); pôr datas que se sobrepõem; «Pedir reserva». | Erro na secção Equipamento: "O equipamento <marca> <modelo> (<n.º série>) não está disponível nesse período." Nada é criado. | |
| U35 | Repetir U34 com datas que **não** se sobrepõem (depois do fim da aprovada). | Reserva criada (pendente). | |
| U36 | Fazer uma reserva sobre o período de uma reserva apenas **pendente** de outro utilizador. | É aceite (só as aprovadas bloqueiam); o conflito só é tratado na aprovação (G08). | |
| U37 | Escrever 1001 caracteres nas observações (colar texto). | O campo não deixa passar de 1000 caracteres (`maxlength`). | |

### 2.5 Minhas reservas e cancelamento

| ID | Passos | Resultado esperado | OK? |
|----|--------|--------------------|-----|
| U38 | «Minhas reservas». | Tabela com N.º, Equipamento (e observações), Período ("… até …"), Estado. Só aparecem reservas do próprio utilizador. Botão «Nova reserva» abre o catálogo. | |
| U39 | Carregar nos filtros «Todas», «Pendente», «Aprovada», «Recusada», «Cancelada». | A lista filtra; o filtro ativo fica escuro. Sem resultados: "Não tem reservas neste estado." + «Ver o catálogo». | |
| U40 | Numa reserva **pendente**, carregar em «Cancelar». | Abre a caixa de confirmação própria (não a do browser): "Cancelar a reserva #N?" com «Voltar» e «Cancelar reserva». | |
| U41 | Na caixa, carregar em «Voltar». | A caixa fecha, nada muda, o foco volta ao botão «Cancelar». | |
| U42 | Repetir e confirmar com «Cancelar reserva». | Flash verde "Reserva cancelada."; estado passa a «Cancelada» e o botão desaparece. | |
| U43 | Cancelar uma reserva **aprovada** ainda não levantada. | Também é permitido: "Reserva cancelada." | |
| U44 | Reservas recusadas, canceladas, ou aprovadas já levantadas (mostram "Levantada"/"Devolvida"). | **Não** têm botão «Cancelar». | |
| U45 | **Reserva já levantada (regra do servidor):** janela A (utilizador) com «Minhas reservas» aberta numa reserva aprovada; na janela B o gestor regista o levantamento dessa reserva (G11). Em A, **sem recarregar**, carregar em «Cancelar» → confirmar. | Flash vermelho: "Não é possível cancelar uma reserva já levantada." | |
| U46 | **Cancelar reserva de outra pessoa (403):** ver o n.º de uma reserva de outro utilizador (como gestor, em «Reservas» → «Todas»). Como `testuser`, em «Minhas reservas» DevTools → no `<form>` do «Cancelar», mudar o `action` de `/reservas/<meu n.º>` para `/reservas/<n.º do outro>`; carregar em «Cancelar» e confirmar. | Página **403 «Sem acesso»**: "Não tem permissão para aceder a esta página." com «Voltar ao painel». A reserva do outro não muda. | |
| U47 | **Cancelar reserva já cancelada (regra do servidor):** abrir «Minhas reservas» em dois separadores; cancelar no 1.º; no 2.º (sem recarregar) cancelar a mesma. | Flash vermelho: "Só é possível cancelar reservas pendentes ou aprovadas." | |

### 2.6 Histórico

| ID | Passos | Resultado esperado | OK? |
|----|--------|--------------------|-----|
| U48 | «Histórico» com a conta nova. | "Ainda não levantou nenhum equipamento." | |
| U49 | «Histórico» depois do cenário E2E (secção 6). | Título "Histórico de empréstimos e devoluções"; colunas Equipamento ("Reserva #N"), Levantado, Devolver até, Devolvido (data + estado final + observações), Situação: «Em curso», «Em atraso», «Devolvido» ou «Devolvido com atraso». | |

---

## 3. Gestor (`gestor`)

### 3.1 Menu e painel de gestão

| ID | Passos | Resultado esperado | OK? |
|----|--------|--------------------|-----|
| G01 | Entrar como `gestor`. | Entra direto no **Painel de gestão** (`/gestao/painel`). Menu com «Painel» (que abre o Painel de gestão) e «Catálogo» + grupo **Gestão**: «Reservas», «Levantamentos e devoluções», «Manutenções». **Sem** «Minhas reservas», «Histórico», botão «Nova reserva» nem Administração. | |
| G02 | «Painel». | Números «Reservas por aprovar», «Aprovadas por levantar», «Empréstimos em curso» (com "· N em atraso" a vermelho se houver). Cartões «Equipamento por estado» (os 4 estados, mesmo com 0, barras e "Total: N equipamentos."), «Reservas por utilizador» (Ativas / Total, top 10), «Empréstimos em atraso» (Utilizador, Equipamento, Devolver até, Atraso) e «Empréstimos em curso». | |
| G03 | No cartão «Reservas por utilizador», carregar num nome. | Abre «Reservas» com filtro «Todas» e a pesquisa preenchida com esse utilizador. | |
| G04 | Carregar no número «Reservas por aprovar». | Abre «Reservas» (pendentes). | |

### 3.2 Reservas (aprovar / recusar)

| ID | Passos | Resultado esperado | OK? |
|----|--------|--------------------|-----|
| G05 | «Reservas». | Abre no filtro **Pendente** (por omissão), ordenadas pelo início. Filtros «Pendente», «Aprovada», «Recusada», «Cancelada» com contagem ao lado, e «Todas». | |
| G06 | Escrever `testuser` (ou parte do email) em «Pesquisar utilizador», sem Enter; depois mudar de separador de estado; por fim carregar no «x» do campo. | Os resultados mudam enquanto escreve, sem recarregar e sem botão «Pesquisar». Os separadores de estado mantêm a pesquisa. O «x» limpa a pesquisa e volta a mostrar todos. | |
| G07 | Numa pendente, «Aprovar». | Sem caixa de confirmação. Flash verde: "Reserva #N aprovada." Sai da lista de pendentes; contagens atualizam. | |
| G08 | **Aprovar reserva em conflito:** criar duas reservas pendentes (dois utilizadores, ou o mesmo) do **mesmo equipamento** com períodos sobrepostos (U36). Aprovar a 1.ª; depois «Aprovar» a 2.ª. | Flash vermelho: "O equipamento <marca> <modelo> (<n.º série>) não está disponível nesse período." A 2.ª continua pendente (pode ser recusada). | |
| G09 | Numa pendente, «Recusar». | Caixa de confirmação vermelha: "Recusar a reserva #N de <utilizador>?" com «Voltar» / «Recusar». Confirmar → flash verde "Reserva #N recusada." | |
| G10 | Uma pendente cujo início já passou. | Aviso a amarelo na coluna Período: "O período já começou." (ou "O período já terminou."). | |
| G10a | **Aprovar duas vezes:** abrir «Reservas» em dois separadores; aprovar no 1.º; no 2.º aprovar a mesma. | Flash vermelho: "Só é possível aprovar reservas pendentes." (Recusar: "Só é possível recusar reservas pendentes.") | |

### 3.3 Levantamentos e devoluções

| ID | Passos | Resultado esperado | OK? |
|----|--------|--------------------|-----|
| G11 | «Levantamentos e devoluções» → cartão «Por levantar». Numa reserva aprovada **já começada e não terminada**, «Registar levantamento». | Sem caixa de confirmação. Flash verde "Levantamento da reserva #N registado." Passa para «Por devolver»; o equipamento fica «Emprestado» (ver catálogo/«Equipamento por estado»). | |
| G12 | **Levantamento antes do início:** numa aprovada que começa no futuro (mostra "Começa daqui a …"), «Registar levantamento». | Caixa: "Esta reserva ainda não começou. Registar o levantamento antes do início?" com «Voltar» / «Registar levantamento». «Voltar» não faz nada; confirmar regista. | |
| G13 | **Levantamento depois do fim:** numa aprovada cujo fim já passou (mostra "O período já terminou." a amarelo), «Registar levantamento». | Caixa: "O período desta reserva já terminou. Registar o levantamento mesmo assim?" Confirmar regista. | |
| G14 | **Levantar duas vezes:** página aberta em dois separadores; registar no 1.º; no 2.º registar a mesma. | Flash vermelho: "Esta reserva já foi levantada." | |
| G15 | **Levantar reserva não aprovada:** em «Por levantar», DevTools → no `<input type="hidden" name="reservation_id">` de uma linha, mudar o `value` para o n.º de uma reserva **pendente** (ver em «Reservas»); «Registar levantamento». | Flash vermelho: "Só é possível levantar reservas aprovadas." | |
| G16 | Cartão «Por devolver»: cada empréstimo mostra utilizador, equipamento, "Reserva #N · levantado em … por gestor", "Devolver até …" e «Em curso» ou «Em atraso» (vermelho, "(… de atraso)"). | Ordenados do mais urgente para o menos. | |
| G17 | Abrir «Registar devolução», deixar «Estado final» = «Bom», observações opcionais, «Confirmar devolução». | Flash verde "Devolução registada. O equipamento está disponível." Aparece em «Últimas devoluções»; equipamento volta a «Disponível». | |
| G18 | Devolução com «Incompleto». | "Devolução registada. O equipamento está disponível." Estado final «Incompleto» nas últimas devoluções. | |
| G19 | **Devolução com «Danificado»** (observação: "Lente riscada"). | Flash verde "Devolução registada. O equipamento foi para manutenção." O equipamento passa a «Em manutenção»; em «Manutenções» → «Em curso» aparece uma manutenção "Reparação após devolução danificada." com "Sem data de fim". No catálogo, verificar disponibilidade desse equipamento → "Tem uma manutenção marcada nesse período." | |
| G19a | Devolver um empréstimo **em atraso**. | Em «Últimas devoluções» aparece "Com atraso" por baixo da data. | |

### 3.4 Manutenções

| ID | Passos | Resultado esperado | OK? |
|----|--------|--------------------|-----|
| G20 | «Manutenções» → «Nova manutenção». Escolher equipamento disponível sem reservas aprovadas, motivo "Limpeza", início **daqui a 2 dias**, fim daqui a 3 dias. «Registar manutenção». | Vai para «Manutenções» (filtro «Todas») com flash "Manutenção registada." Situação «Agendada». O equipamento continua «Disponível» (ainda não começou). | |
| G21 | Filtros «Em curso» (omissão), «Agendadas», «Terminadas», «Todas». | Cada um mostra só as do seu tipo; vazio: "Não há manutenções nesta lista." / "Não há manutenções registadas." | |
| G22 | Na agendada de G20: botões disponíveis. | «Editar» e «Apagar» (sem «Terminar», porque ainda não começou). | |
| G23 | «Editar» → mudar motivo e fim (para daqui a 4 dias) → «Guardar». | Flash "Manutenção atualizada." O início não é editável (aparece só como texto). | |
| G24 | **RN02 — manutenção sobre reserva aprovada:** «Nova manutenção» num equipamento com reserva **aprovada** futura, com período que a apanhe (ou sem fim). | Erro no campo Início: "O equipamento tem reservas aprovadas nesse período." Nada é criado. | |
| G25 | **Editar fim sobre reserva aprovada:** numa manutenção agendada, editar o fim de modo a passar por cima de uma reserva aprovada do mesmo equipamento (ou deixar o fim em branco). | Erro no campo Fim: "O equipamento tem reservas aprovadas nesse período." | |
| G26 | **Fim antes do início:** «Nova manutenção» — no calendário do «Fim» as datas antes do início estão bloqueadas. Com DevTools (apagar `data-depois-de`/`min`) ou escrevendo à mão, pôr fim antes do início e registar. | Erro no campo Fim: "A data de fim tem de ser posterior à data de início." | |
| G27 | **Editar com fim no passado:** «Editar» de uma manutenção em curso; DevTools → apagar `min` do Fim; pôr uma hora já passada; «Guardar». | Erro: "A data de fim tem de estar no futuro. Para terminar já, use terminar." | |
| G28 | «Nova manutenção» com início = agora (valor por omissão) e sem fim. | Situação «Em curso», Fim "Sem data de fim". O equipamento passa logo a «Em manutenção». | |
| G29 | Na manutenção em curso, «Terminar». | Caixa: "Terminar agora a manutenção de <marca> <modelo>?" → «Terminar». Flash "Manutenção terminada."; vai para «Terminadas»; o equipamento volta a «Disponível» (se não tiver outra manutenção aberta). | |
| G30 | Manutenção **terminada**: botões. | Nenhum botão (nem Editar, nem Terminar, nem Apagar). Abrir à mão `/gestao/manutencoes/<id>/editar` → volta à lista com flash vermelho "Esta manutenção já foi terminada." | |
| G31 | Manutenção **em curso**: não há botão «Apagar» (já começou). | Só «Editar» e «Terminar». (Regra do servidor, se forçado: "Só é possível apagar uma manutenção que ainda não começou.") | |
| G32 | Na agendada (G20/G23), «Apagar». | Caixa vermelha "Apagar esta manutenção agendada?" → «Apagar». Flash "Manutenção apagada." | |
| G33 | **Terminar manutenção agendada (regra do servidor):** com uma manutenção em curso e outra agendada, DevTools → no `<form>` do «Terminar» da em curso, mudar o `action` de `/gestao/manutencoes/<id>/terminar` para o id da **agendada** (vê-se no URL do «Editar» dela); confirmar. | Flash vermelho: "Esta manutenção ainda não começou." A em curso não é terminada. | |

### 3.5 Gestor sem acesso à Administração

| ID | Passos | Resultado esperado | OK? |
|----|--------|--------------------|-----|
| G34 | Como gestor, abrir http://localhost:8000/admin/categorias, `/admin/equipamentos`, `/admin/utilizadores`, `/admin/categorias/criar`. | Página **403 «Sem acesso»**: "Não tem permissão para aceder a este recurso." com «Voltar ao painel» (menu continua visível). | |
| G35 | Como gestor, abrir «Catálogo». | Vê também o equipamento **inativo** (Neewer 660) e a opção «Inativo» no filtro «Estado atual»; **nenhum** equipamento tem botão «Reservar» (só «Detalhes»). Em «Detalhes», «Verificar» mostra se está disponível, mas sem o botão «Reservar neste período». | |

---

## 4. Administrador (`admin`)

| ID | Passos | Resultado esperado | OK? |
|----|--------|--------------------|-----|
| A01 | Entrar como `admin`. | Entra direto no **Painel de gestão**. Menu com «Painel» e «Catálogo» + **Gestão** + **Administração** («Categorias», «Utilizadores»), **sem** «Minhas reservas», «Histórico» nem «Nova reserva». Todas as páginas de gestor funcionam também; no catálogo não há botões «Reservar». | |

### 4.1 Categorias

| ID | Passos | Resultado esperado | OK? |
|----|--------|--------------------|-----|
| A02 | «Categorias». | Tabela Nome, Descrição ("—" se vazia), Equipamentos (número com ligação), «Editar»; «Apagar» só nas que têm 0 equipamentos. Nota: "Só se apagam categorias sem equipamentos, …" | |
| A03 | «Nova categoria» → Nome "Drones", descrição → «Criar categoria». | Flash "Categoria "Drones" criada." | |
| A04 | **Nome repetido:** «Nova categoria» com o nome de uma que já existe. | Erro no campo: "Já existe uma categoria com este nome." | |
| A05 | «Editar» uma categoria e guardar sem mudar o nome. | Aceita (o próprio nome não conta como repetido): "Categoria "…" atualizada." | |
| A06 | «Editar» e mudar para o nome de **outra** categoria. | "Já existe uma categoria com este nome." | |
| A07 | Carregar no número de equipamentos de uma categoria. | Abre o «Catálogo» filtrado por essa categoria. | |
| A08 | «Apagar» na categoria "Drones" (vazia). | Caixa vermelha "Apagar a categoria Drones?" → «Apagar». Flash "Categoria "Drones" apagada." | |
| A09 | **Apagar categoria com equipamento:** as categorias com equipamentos não têm botão «Apagar». Para testar a regra do servidor: DevTools → no form «Apagar» de uma categoria vazia, mudar o `action` para `/admin/categorias/<id de uma com equipamentos>`; confirmar. | Flash vermelho: "Não é possível apagar uma categoria com equipamentos." A categoria continua lá. | |
| A10 | Nova categoria com nome vazio (DevTools → apagar `required`). | "O campo nome é obrigatório." | |

### 4.2 Equipamentos

| ID | Passos | Resultado esperado | OK? |
|----|--------|--------------------|-----|
| A11 | **Não há página «Equipamentos»:** abrir o «Catálogo» como `admin`. | No topo, botão «Novo equipamento». Em cada cartão, à direita, «Editar» e «Apagar»; vê também os inativos. Na página de um equipamento, «Editar» ao lado do nome. Como `gestor` e `testuser` estes botões não aparecem. Abrir à mão `/admin/equipamentos` → volta ao «Catálogo». | |
| A12 | No «Catálogo», filtrar por estado «Inativo». | Só o Neewer 660 (e outros inativos), com «Editar» e «Apagar». | |
| A12a | **Imagens:** «Editar» um equipamento → «Adicionar imagens» → escolher 2 ou 3 PNG/JPEG. | Aparecem em miniatura com a etiqueta «Nova»; a primeira tem «Capa». | |
| A12b | Mudar a ordem com as setas e arrastando uma miniatura para outra posição; «Guardar». Abrir o equipamento no «Catálogo» (como `testuser`). | No catálogo, o cartão mostra a imagem que ficou em 1.º lugar. Na página do equipamento aparece a grande e, por baixo, as miniaturas pela mesma ordem; clicar numa troca a grande. | |
| A12c | Voltar a «Editar», «Remover» uma (ou todas) e «Guardar». | A imagem removida deixa de aparecer em todo o lado. Sem imagens, o catálogo mostra o ícone de câmara. | |
| A12d | **Ficheiros recusados:** escolher um GIF/WebP, ou um PNG com mais de 2 MB, ou mais de 10 imagens no total. | Aviso a vermelho por baixo do botão ("… não é PNG nem JPEG.", "… tem mais de 2 MB.", "No máximo 10 imagens…") e o ficheiro não entra na lista. | |
| A13 | «Novo equipamento»: categoria, marca, modelo, n.º de série novo, estado «Disponível» → «Criar equipamento». | Flash "Equipamento <marca> <modelo> criado." Aparece no catálogo do utilizador. | |
| A14 | **N.º de série repetido:** novo equipamento com o n.º de série de um existente. | Erro no campo: "Já existe um equipamento com este número de série." | |
| A15 | No novo equipamento, o menu «Estado» só tem «Disponível» e «Inativo». | Texto de ajuda: "Inativo: deixa de aparecer no catálogo e não pode ser reservado." | |
| A16 | Editar o equipamento criado e pôr «Inativo» → «Guardar». Como `testuser`, procurar no catálogo. | Flash "… atualizado." O utilizador deixa de o ver (e o URL direto dá 404). Voltar a pô-lo «Disponível». | |
| A17 | **Estado bloqueado (emprestado):** «Editar» um equipamento «Emprestado». | Em vez do menu aparece a etiqueta «Emprestado» e "Muda sozinho quando o equipamento é devolvido ou a manutenção termina." Mudar a descrição e guardar → aceita, estado mantém-se. | |
| A18 | Mesmo teste com um equipamento «Em manutenção». | Igual: estado não editável. | |
| A19 | **Estado bloqueado (regra do servidor):** no form de um emprestado, DevTools → acrescentar `<select name="state"><option value="disponivel" selected></option></select>` (ou abrir a página de edição antes do levantamento e guardar depois). | Erro: "Não é possível alterar o estado de um equipamento emprestado ou em manutenção." | |
| A20 | **Apagar equipamento com histórico:** «Apagar» num equipamento que já teve reservas ou manutenções. | Caixa "Apagar <marca> <modelo> (<n.º série>)?" → confirmar → flash vermelho: "Não é possível apagar um equipamento com reservas ou manutenções. Pode marcá-lo como inativo." | |
| A21 | «Apagar» no equipamento criado em A13 (sem histórico). | Flash "Equipamento <marca> <modelo> apagado." | |
| A22 | Depois de «Guardar» ou «Apagar» um equipamento. | Volta ao «Catálogo» com o toast verde. «Cancelar» no formulário também volta ao catálogo (ou à página do equipamento, ao editar). | |
| A23 | Novo equipamento com campos vazios (DevTools → apagar `required`). | "O campo categoria é obrigatório.", "O campo marca é obrigatório.", etc. | |

### 4.3 Utilizadores

| ID | Passos | Resultado esperado | OK? |
|----|--------|--------------------|-----|
| A24 | «Utilizadores». | Tabela Utilizador (+ email), Registado em, Reservas, Papel. A linha do `admin` diz "(a sua conta)" e mostra só a etiqueta «Administrador» (sem menu). | |
| A25 | Escrever parte de um nome/email; escolher «Papel» = Gestor; usar o «x» de cada campo e «Limpar tudo». | Filtra ao escrever e ao escolher, sem botão «Filtrar». Cada «x» limpa só esse campo. | |
| A26 | Na conta nova (V05), mudar o papel para «Gestor» → «Alterar». | Flash "O papel de <nome> passou a Gestor." Ao entrar com essa conta aparece o menu Gestão. Voltar a «Utilizador». | |
| A27 | **Admin não se despromove:** DevTools → no form «Alterar» de outro utilizador, mudar o `action` para `/admin/utilizadores/<user_id do admin>` (o id do admin vê-se no `action` antes de ser mudado, ou é normalmente o 3); escolher «Utilizador» → «Alterar». | Caixa vermelha no topo: "Não pode retirar o papel de administrador à sua própria conta." O admin continua administrador. | |
| A28 | Pôr um papel inválido (DevTools → mudar o `value` de uma opção para `chefe`) → «Alterar». | Caixa vermelha: "O valor escolhido para papel não é válido." | |

### 4.4 Perfil (qualquer conta)

| ID | Passos | Resultado esperado | OK? |
|----|--------|--------------------|-----|
| A29 | Como `admin`, «Perfil» → «Apagar conta» → palavra-passe certa. | Erro: "Um administrador não pode apagar a sua própria conta." | |
| A30 | Como `testuser` (tem reservas), «Apagar conta» com a palavra-passe certa. | Erro: "Não é possível apagar uma conta com reservas ou empréstimos registados." | |
| A31 | «Apagar conta» com palavra-passe errada. | "A palavra-passe está incorreta." | |

---

## 5. Transversais

| ID | Passos | Resultado esperado | OK? |
|----|--------|--------------------|-----|
| T01 | **403 por papel:** como `testuser`, abrir à mão `/gestao/painel`, `/gestao/reservas`, `/gestao/emprestimos`, `/gestao/manutencoes`, `/gestao/manutencoes/criar`, `/admin/categorias`, `/admin/equipamentos`, `/admin/utilizadores`. | Todas dão **403 «Sem acesso»** — "Não tem permissão para aceder a este recurso." — com o menu normal e «Voltar ao painel». | |
| T02 | Como gestor, os mesmos URLs de `/admin/...`. | 403 (G34). Os de `/gestao/...` abrem. | |
| T03 | Como admin, todos os URLs acima. | Todos abrem. | |
| T03a | **Só o utilizador reserva:** como `gestor` e depois como `admin`, abrir à mão `/reservas`, `/reservas/criar` e `/historico`, e depois `/dashboard`. Confirmar também que o menu (desktop e ☰ em 375 px) não tem «Minhas reservas» nem «Histórico». | Os três primeiros dão **403 «Sem acesso»** — "Não tem permissão para aceder a este recurso." `/dashboard` leva ao **Painel de gestão**. Como `testuser`, todos abrem normalmente (U48/U49). | |
| T04 | **Telemóvel 375 px:** F12 → ícone de dispositivo (Ctrl+Shift+M) → largura 375. Percorrer Início, Login, Catálogo, Nova reserva, Minhas reservas (como utilizador), Painel de gestão (como gestor), Levantamentos, Equipamentos. | Sem deslocação horizontal da página (as tabelas largas deslocam-se dentro do seu cartão). Botões e campos usáveis. | |
| T05 | Em 375 px, carregar no botão «Menu» (☰). | Abre o menu com as entradas, os grupos «Gestão»/«Administração» (conforme o papel), o nome e "email · papel", «Perfil» e «Terminar sessão». | |
| T06 | Em 375 px, abrir a caixa de confirmação (ex.: Cancelar reserva). | A caixa aparece em baixo, botões em coluna, legível. | |
| T07 | **Mensagens em português:** provocar erros em vários formulários (V06–V11, U29, U31, U32, A04, A14, G24…). | Todas as mensagens estão em português de Portugal (nenhuma "The … field is required."). | |
| T08 | **Caixa de confirmação — Escape:** abrir qualquer confirmação (Cancelar reserva, Recusar, Apagar, Terminar) e carregar em **Escape**. | A caixa fecha, nada é enviado, o foco volta ao botão que a abriu. | |
| T09 | Abrir uma confirmação e carregar em «Voltar». | Igual a T08. | |
| T10 | Abrir uma confirmação e clicar fora dela (fundo escuro). | Fecha sem enviar. | |
| T11 | Abrir uma confirmação e carregar várias vezes em **Tab**. | O foco só alterna entre «Voltar» e o botão de confirmar (não sai da caixa). Ao abrir, o foco está em «Voltar». | |
| T12 | Confirmações perigosas (Recusar, Apagar) vs. normais (Cancelar reserva, Terminar, Registar levantamento). | Perigosas: ícone e botão de confirmar vermelhos. Normais: ícone amarelo e botão de confirmar cinzento-escuro. | |
| T13 | **Datas fim antes do início bloqueadas** em todos os pares: Catálogo (Início/Fim), Detalhes do equipamento (Verificar disponibilidade), Nova reserva, Nova manutenção. | Em todos, o calendário do Fim não deixa escolher antes do Início + 1 minuto; ao mudar o Início, o mínimo do Fim acompanha. | |
| T14 | Em «Detalhes» → «Verificar disponibilidade», escrever à mão um fim anterior e «Verificar». | O browser recusa (min); se contornado com DevTools: "A data de fim tem de ser posterior à data de início." | |
| T15 | Alterar o idioma do browser não muda nada: os textos da app continuam em PT. | | |

---

## 6. Cenários de ponta a ponta

### 6.1 Empréstimo normal (devolvido a tempo)

Usar duas janelas: **A** = utilizador (conta nova de V05), **B** = `gestor`.

| ID | Passos | Resultado esperado | OK? |
|----|--------|--------------------|-----|
| E01 | **A:** Catálogo → período "hoje, daqui a 5 min" até "amanhã à mesma hora" → «Reservar» num equipamento disponível → «Adicionar equipamento» → «Adicionar» outro → escrever observações → «Pedir reserva». | "Reserva criada. Fica pendente até um gestor a aprovar." Reserva #N «Pendente» com 2 equipamentos. Painel: «À espera de aprovação» = 1. | |
| E02 | **B:** Painel → «Reservas por aprovar» ≥ 1 → «Reservas» → encontrar #N (pesquisar pelo nome da conta) → «Aprovar». | "Reserva #N aprovada." | |
| E03 | **A:** recarregar «Minhas reservas». | #N «Aprovada», ainda com botão «Cancelar». No catálogo, esses equipamentos já não aparecem no filtro do mesmo período. | |
| E04 | **B:** «Levantamentos e devoluções» → #N em «Por levantar» (com "Começa daqui a …" se ainda não começou) → «Registar levantamento» (confirmar se pedir). | "Levantamento da reserva #N registado." #N passa para «Por devolver». Os 2 equipamentos ficam «Emprestado». | |
| E05 | **A:** Painel e Minhas reservas. | Painel: «Por devolver» = 1, «Próximas devoluções» com "Devolver até …" e «Em curso». Minhas reservas: #N mostra "Levantada" e já **não** tem «Cancelar». Histórico: linha com Situação «Em curso». | |
| E06 | **B:** «Registar devolução» → «Bom» → observação "Tudo ok" → «Confirmar devolução». | "Devolução registada. O equipamento está disponível." Aparece em «Últimas devoluções» sem "Com atraso". Equipamentos voltam a «Disponível». | |
| E07 | **A:** «Histórico» e Painel. | Histórico: Devolvido = data + «Bom» + "Tudo ok", Situação «Devolvido». Painel: «Últimas devoluções» com a entrada; «Por devolver» = 0; #N deixa de estar nas «Reservas ativas». Minhas reservas: #N "Devolvida". | |

### 6.2 Variante: devolução em atraso

| ID | Passos | Resultado esperado | OK? |
|----|--------|--------------------|-----|
| E08 | **A:** Nova reserva com início daqui a **2 minutos** e fim daqui a **4 minutos** (1 equipamento). | Pendente. | |
| E09 | **B:** Aprovar e registar levantamento (aparece a confirmação "Esta reserva ainda não começou…" se for antes do início). | Empréstimo em curso. | |
| E10 | Esperar que passe a hora de fim e recarregar. | **A — Painel:** «Em atraso» = 1 a vermelho e aviso "Tem um empréstimo em atraso. Devolva o equipamento o mais depressa possível."; em «Próximas devoluções» a etiqueta «Em atraso». **B — Painel de gestão:** "· 1 em atraso" e linha em «Empréstimos em atraso» com o tempo de atraso. **B — Levantamentos:** em «Por devolver» a data a vermelho "(… de atraso)" e «Em atraso». **Catálogo (A):** Detalhes desse equipamento → "Reservado · ainda não devolvido"; verificar qualquer período futuro → indisponível ("Já tem uma reserva aprovada (ou um empréstimo por devolver) nesse período."). | |
| E11 | **B:** registar devolução «Danificado» com observação "Bateria não carrega". | "Devolução registada. O equipamento foi para manutenção." Em «Últimas devoluções»: "Com atraso" + «Danificado». Equipamento «Em manutenção» e manutenção aberta "Reparação após devolução danificada.". | |
| E12 | **A:** Histórico. | Situação «Devolvido com atraso», estado final «Danificado», observação visível. Painel: «Em atraso» volta a 0. | |
| E13 | **B:** «Manutenções» → «Terminar» a manutenção do equipamento. | "Manutenção terminada." Equipamento volta a «Disponível» e reaparece livre no catálogo. | |

---

## Resumo

| Secção | Testes |
|--------|--------|
| Preparação (P) | 7 |
| Visitante e registo (V) | 14 |
| Utilizador (U) | 49 |
| Gestor (G) | 37 |
| Administrador (A) | 35 |
| Transversais (T) | 16 |
| Ponta a ponta (E) | 13 |
