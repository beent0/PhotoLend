# Diagrama ER

Gerado a partir de `database/migrations/`. Tabelas do framework (`cache`, `jobs`, `sessions`, `password_reset_tokens`, `personal_access_tokens`) omitidas; `users` incluída.

```mermaid
erDiagram
    users ||--o{ reservas : "faz (user_id)"
    users ||--o{ emprestimos : "regista (manager_id)"
    categorias ||--o{ equipamentos : "agrupa (category_id)"
    reservas ||--|{ reserva_equipamento : "inclui (reservation_id)"
    equipamentos ||--o{ reserva_equipamento : "consta (equipment_id)"
    reservas ||--o| emprestimos : "origina (reservation_id)"
    emprestimos ||--o| devolucoes : "termina em (loan_id)"
    equipamentos ||--o{ manutencoes : "tem (equipment_id)"
    equipamentos ||--o{ equipamento_imagens : "tem fotografias (equipment_id)"

    users {
        bigint user_id PK
        string username UK
        string email UK
        timestamp email_verified_at "nullable"
        string password
        string role "default utilizador"
        string remember_token "nullable"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }
    categorias {
        bigint category_id PK
        string category_name
        text description "nullable"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }
    equipamentos {
        bigint equipment_id PK
        bigint category_id FK
        string serial_number UK
        string brand
        string model
        string state "default disponivel"
        text description "nullable"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }
    reservas {
        bigint reservation_id PK
        bigint user_id FK
        datetime start_date
        datetime end_date "CHECK end_date > start_date (MySQL/MariaDB)"
        string state "default pendente"
        text observations "nullable"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }
    reserva_equipamento {
        bigint reservation_id PK, FK
        bigint equipment_id PK, FK
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }
    emprestimos {
        bigint loan_id PK
        bigint reservation_id FK, UK
        bigint manager_id FK
        datetime picked_up_at
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }
    devolucoes {
        bigint return_id PK
        bigint loan_id FK, UK
        datetime returned_at
        string final_state
        text observations "nullable"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }
    manutencoes {
        bigint maintenance_id PK
        bigint equipment_id FK
        datetime start_date
        datetime end_date "nullable; CHECK NULL ou > start_date (MySQL/MariaDB)"
        text motive
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }
    equipamento_imagens {
        bigint image_id PK
        bigint equipment_id FK
        string path
        smallint position "default 0; 0 = capa"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }
```
