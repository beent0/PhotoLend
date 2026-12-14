<?php

// Validation messages in European Portuguese (#40). Used by the Web forms and the API.

return [

    'accepted' => 'O campo :attribute tem de ser aceite.',
    'active_url' => 'O campo :attribute tem de ser um URL válido.',
    'after' => 'O campo :attribute tem de ser uma data posterior a :date.',
    'after_or_equal' => 'O campo :attribute tem de ser uma data igual ou posterior a :date.',
    'alpha' => 'O campo :attribute só pode ter letras.',
    'alpha_dash' => 'O campo :attribute só pode ter letras, números, hífenes e sublinhados.',
    'alpha_num' => 'O campo :attribute só pode ter letras e números.',
    'array' => 'O campo :attribute tem de ser uma lista.',
    'ascii' => 'O campo :attribute só pode ter letras, números e símbolos simples.',
    'before' => 'O campo :attribute tem de ser uma data anterior a :date.',
    'before_or_equal' => 'O campo :attribute tem de ser uma data igual ou anterior a :date.',
    'between' => [
        'array' => 'O campo :attribute tem de ter entre :min e :max elementos.',
        'file' => 'O campo :attribute tem de ter entre :min e :max kilobytes.',
        'numeric' => 'O campo :attribute tem de estar entre :min e :max.',
        'string' => 'O campo :attribute tem de ter entre :min e :max caracteres.',
    ],
    'boolean' => 'O campo :attribute tem de ser verdadeiro ou falso.',
    'confirmed' => 'A confirmação do campo :attribute não coincide.',
    'current_password' => 'A palavra-passe está incorreta.',
    'date' => 'O campo :attribute tem de ser uma data válida.',
    'date_equals' => 'O campo :attribute tem de ser uma data igual a :date.',
    'date_format' => 'O campo :attribute tem de seguir o formato :format.',
    'different' => 'Os campos :attribute e :other têm de ser diferentes.',
    'digits' => 'O campo :attribute tem de ter :digits dígitos.',
    'digits_between' => 'O campo :attribute tem de ter entre :min e :max dígitos.',
    'distinct' => 'O campo :attribute tem um valor repetido.',
    'email' => 'O campo :attribute tem de ser um endereço de email válido.',
    'ends_with' => 'O campo :attribute tem de terminar com um destes valores: :values.',
    'enum' => 'O valor escolhido para :attribute não é válido.',
    'exists' => 'O valor escolhido para :attribute não existe.',
    'filled' => 'O campo :attribute tem de ter um valor.',
    'gt' => [
        'array' => 'O campo :attribute tem de ter mais de :value elementos.',
        'file' => 'O campo :attribute tem de ter mais de :value kilobytes.',
        'numeric' => 'O campo :attribute tem de ser maior que :value.',
        'string' => 'O campo :attribute tem de ter mais de :value caracteres.',
    ],
    'gte' => [
        'array' => 'O campo :attribute tem de ter :value elementos ou mais.',
        'file' => 'O campo :attribute tem de ter :value kilobytes ou mais.',
        'numeric' => 'O campo :attribute tem de ser maior ou igual a :value.',
        'string' => 'O campo :attribute tem de ter :value caracteres ou mais.',
    ],
    'in' => 'O valor escolhido para :attribute não é válido.',
    'integer' => 'O campo :attribute tem de ser um número inteiro.',
    'lowercase' => 'O campo :attribute tem de estar em minúsculas.',
    'lt' => [
        'array' => 'O campo :attribute tem de ter menos de :value elementos.',
        'file' => 'O campo :attribute tem de ter menos de :value kilobytes.',
        'numeric' => 'O campo :attribute tem de ser menor que :value.',
        'string' => 'O campo :attribute tem de ter menos de :value caracteres.',
    ],
    'lte' => [
        'array' => 'O campo :attribute não pode ter mais de :value elementos.',
        'file' => 'O campo :attribute tem de ter :value kilobytes ou menos.',
        'numeric' => 'O campo :attribute tem de ser menor ou igual a :value.',
        'string' => 'O campo :attribute tem de ter :value caracteres ou menos.',
    ],
    'max' => [
        'array' => 'O campo :attribute não pode ter mais de :max elementos.',
        'file' => 'O campo :attribute não pode ter mais de :max kilobytes.',
        'numeric' => 'O campo :attribute não pode ser maior que :max.',
        'string' => 'O campo :attribute não pode ter mais de :max caracteres.',
    ],
    'min' => [
        'array' => 'O campo :attribute tem de ter pelo menos :min elementos.',
        'file' => 'O campo :attribute tem de ter pelo menos :min kilobytes.',
        'numeric' => 'O campo :attribute tem de ser pelo menos :min.',
        'string' => 'O campo :attribute tem de ter pelo menos :min caracteres.',
    ],
    'not_in' => 'O valor escolhido para :attribute não é válido.',
    'numeric' => 'O campo :attribute tem de ser um número.',
    'password' => [
        'letters' => 'O campo :attribute tem de ter pelo menos uma letra.',
        'mixed' => 'O campo :attribute tem de ter pelo menos uma maiúscula e uma minúscula.',
        'numbers' => 'O campo :attribute tem de ter pelo menos um número.',
        'symbols' => 'O campo :attribute tem de ter pelo menos um símbolo.',
        'uncompromised' => 'Esta :attribute apareceu numa fuga de dados. Escolha outra.',
    ],
    'present' => 'O campo :attribute tem de estar presente.',
    'prohibited' => 'O campo :attribute não é permitido.',
    'regex' => 'O formato do campo :attribute não é válido.',
    'required' => 'O campo :attribute é obrigatório.',
    'required_if' => 'O campo :attribute é obrigatório quando :other é :value.',
    'required_unless' => 'O campo :attribute é obrigatório, a não ser que :other seja :values.',
    'required_with' => 'O campo :attribute é obrigatório quando :values está preenchido.',
    'required_with_all' => 'O campo :attribute é obrigatório quando :values estão preenchidos.',
    'required_without' => 'O campo :attribute é obrigatório quando :values não está preenchido.',
    'required_without_all' => 'O campo :attribute é obrigatório quando nenhum de :values está preenchido.',
    'same' => 'Os campos :attribute e :other têm de coincidir.',
    'size' => [
        'array' => 'O campo :attribute tem de ter :size elementos.',
        'file' => 'O campo :attribute tem de ter :size kilobytes.',
        'numeric' => 'O campo :attribute tem de ser :size.',
        'string' => 'O campo :attribute tem de ter :size caracteres.',
    ],
    'starts_with' => 'O campo :attribute tem de começar com um destes valores: :values.',
    'string' => 'O campo :attribute tem de ser texto.',
    'timezone' => 'O campo :attribute tem de ser um fuso horário válido.',
    'unique' => 'Já existe um registo com este :attribute.',
    'uppercase' => 'O campo :attribute tem de estar em maiúsculas.',
    'url' => 'O campo :attribute tem de ser um URL válido.',

    /*
    | Messages for a specific field and rule.
    */
    'custom' => [
        'category_name' => [
            'unique' => 'Já existe uma categoria com este nome.',
        ],
        'serial_number' => [
            'unique' => 'Já existe um equipamento com este número de série.',
        ],
        'username' => [
            'unique' => 'Este nome de utilizador já está a ser usado.',
        ],
        'email' => [
            'unique' => 'Este email já está registado.',
        ],
        'equipamentos' => [
            'required' => 'Selecione pelo menos um equipamento.',
        ],
        'fim' => [
            'after' => 'A data de fim tem de ser posterior à data de início.',
        ],
        'end_date' => [
            'after' => 'A data de fim tem de ser posterior à data de início.',
        ],
    ],

    /*
    | Field names as the user sees them.
    */
    'attributes' => [
        'login' => 'email ou nome de utilizador',
        'username' => 'nome de utilizador',
        'email' => 'email',
        'password' => 'palavra-passe',
        'current_password' => 'palavra-passe atual',
        'role' => 'papel',
        'category_name' => 'nome',
        'category_id' => 'categoria',
        'description' => 'descrição',
        'serial_number' => 'número de série',
        'brand' => 'marca',
        'model' => 'modelo',
        'state' => 'estado',
        'equipamentos' => 'equipamentos',
        'equipamentos.*' => 'equipamento',
        'equipment_id' => 'equipamento',
        'reservation_id' => 'reserva',
        'loan_id' => 'empréstimo',
        'start_date' => 'data de início',
        'end_date' => 'data de fim',
        'inicio' => 'data de início',
        'fim' => 'data de fim',
        'observations' => 'observações',
        'motive' => 'motivo',
        'final_state' => 'estado final',
        'search' => 'pesquisa',
        'per_page' => 'resultados por página',
    ],

];
