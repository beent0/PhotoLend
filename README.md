# PhotoLend

[![CI](https://github.com/beent0/PhotoLend/actions/workflows/ci.yml/badge.svg)](https://github.com/beent0/PhotoLend/actions/workflows/ci.yml)

Aplicação Web para o empréstimo institucional de equipamento de fotografia e vídeo: catálogo, reservas, empréstimos, devoluções e manutenções.

Projeto de Programação Web, Universidade dos Açores (2026/2027). Autores: Manuel Santos, Yuri Moreira, João Bento.

## Tecnologias

- PHP 8.3 ou superior, Laravel 13 e Eloquent
- MySQL ou MariaDB (usamos o MariaDB 10.4 do XAMPP); o SQLite também funciona
- Laravel Breeze (Blade, Tailwind CSS 3, Alpine.js) e Vite
- Laravel Sanctum para a API

## Instalação

É preciso ter PHP 8.3 ou superior, Composer, Node.js com npm e um servidor MySQL ou MariaDB a correr.

```sh
git clone https://github.com/beent0/PhotoLend.git
cd PhotoLend
composer setup
php artisan storage:link
php artisan migrate:fresh --seed
```

O `composer setup` instala as dependências, cria o `.env` a partir do `.env.example`, gera a chave da aplicação, corre as migrations e compila o frontend. O `storage:link` torna públicas as fotografias dos equipamentos. O `migrate:fresh --seed` apaga todas as tabelas e cria os dados de demonstração.

### Base de dados

O `.env.example` usa MySQL:

```ini
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=photolend
DB_USERNAME=root
DB_PASSWORD=
```

Altere as credenciais no `.env` se as suas forem outras. O `migrate --force` cria a base de dados `photolend` se ela não existir.

Com o XAMPP em Linux, arranque o MariaDB com `sudo /opt/lampp/lampp startmysql` e indique o socket no `.env`:

```ini
DB_SOCKET=/opt/lampp/var/mysql/mysql.sock
```

Para usar SQLite, defina `DB_CONNECTION=sqlite` e retire as outras linhas `DB_`. As restrições CHECK das datas (RN03) só são criadas em MySQL e MariaDB.

### Contas de demonstração

O seeder cria uma conta por papel, todas com a palavra-passe `password`:

| Utilizador | Papel |
|---|---|
| `testuser` | utilizador |
| `gestor` | gestor |
| `admin` | administrador |

## Desenvolvimento

```sh
php artisan serve   # aplicação em http://localhost:8000
composer dev        # servidor, fila, registos e Vite em simultâneo
composer test       # testes (SQLite em memória, por omissão)
```

Para correr os testes em MariaDB ou MySQL, que é onde existem as restrições CHECK, crie a base de dados `photolend_test` e execute:

```sh
DB_CONNECTION=mysql DB_DATABASE=photolend_test php artisan test
```

## Base de dados

As tabelas seguem o modelo de domínio do relatório: `users`, `categorias`, `equipamentos`, `equipamento_imagens`, `reservas`, `reserva_equipamento`, `emprestimos`, `devolucoes` e `manutencoes`.

Papéis dos utilizadores (`users.role`): `utilizador`, `gestor` e `administrador`. O acesso é controlado por Gates definidos em `AppServiceProvider` e pelo middleware `can:` nas rotas.

## Documentação

- `docs/report/`: relatório da Entrega 2 (`report.md` e o PDF gerado)
- `docs/api.md`: documentação da API REST, endpoint a endpoint
- `docs/testes-manuais.md`: guião de testes manuais da interface Web
- `docs/defesa-*.md`: guiões da defesa individual de cada elemento

## Organização do projeto

- `obsidianOrganization/TODO.md`: lista de tarefas, dividida pelos três elementos
- `obsidianOrganization/Changes/`: uma nota por cada alteração ao código

## Integração contínua

O GitHub Actions (`.github/workflows/ci.yml`) corre em cada pull request e em cada push para `master`:

- Testes: PHP 8.4, `composer install`, `npm run build` e `php artisan test` (SQLite em memória)
- Estilo do código: `vendor/bin/pint --test`
