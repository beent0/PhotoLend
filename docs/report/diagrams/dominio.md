# Modelo de domínio

Atualizado a partir de `database/migrations/` (Entrega 2). Em relação à Entrega 1: sem `due_date` (a data limite é `reservas.end_date`), datas `dateTime`, `emprestimos.manager_id` e a tabela `equipamento_imagens`. Tabelas do framework omitidas.

```mermaid
classDiagram
    direction LR

    class User {
        bigint user_id PK
        string username
        string email
        timestamp email_verified_at
        string password
        string role
        string remember_token
    }
    class Categoria {
        bigint category_id PK
        string category_name
        text description
    }
    class Equipamento {
        bigint equipment_id PK
        bigint category_id FK
        string serial_number
        string brand
        string model
        string state
        text description
    }
    class EquipamentoImagem {
        bigint image_id PK
        bigint equipment_id FK
        string path
        smallint position
    }
    class Reserva {
        bigint reservation_id PK
        bigint user_id FK
        dateTime start_date
        dateTime end_date
        string state
        text observations
    }
    class Reserva_Equipamento {
        bigint reservation_id PK, FK
        bigint equipment_id PK, FK
    }
    class Emprestimo {
        bigint loan_id PK
        bigint reservation_id FK
        bigint manager_id FK
        dateTime picked_up_at
    }
    class Devolucao {
        bigint return_id PK
        bigint loan_id FK
        dateTime returned_at
        string final_state
        text observations
    }
    class Manutencao {
        bigint maintenance_id PK
        bigint equipment_id FK
        dateTime start_date
        dateTime end_date
        text motive
    }

    User "1" --> "0..*" Reserva : user_id
    Categoria "1" --> "0..*" Equipamento : category_id
    Reserva "1" --> "1..*" Reserva_Equipamento : reservation_id
    Equipamento "1" --> "0..*" Reserva_Equipamento : equipment_id
    Reserva "1" --> "0..1" Emprestimo : reservation_id
    Emprestimo "1" --> "0..1" Devolucao : loan_id
    Equipamento "1" --> "0..*" Manutencao : equipment_id
    User "1" --> "0..*" Emprestimo : manager_id
    Equipamento "1" --> "0..*" EquipamentoImagem : equipment_id
```
