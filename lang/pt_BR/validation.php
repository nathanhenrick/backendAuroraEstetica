<?php

// Só as regras que a API usa.
return [
    'array' => 'O campo :attribute deve ser uma lista.',
    'boolean' => 'O campo :attribute deve ser sim ou não.',
    'dimensions' => 'A imagem de :attribute é grande demais.',
    'distinct' => 'O campo :attribute tem item repetido.',
    'email' => 'O campo :attribute deve ser um e-mail válido.',
    'exists' => 'O valor escolhido em :attribute não existe.',
    'image' => 'O campo :attribute deve ser uma imagem.',
    'integer' => 'O campo :attribute deve ser um número inteiro.',
    'max' => [
        'array' => 'O campo :attribute pode ter no máximo :max itens.',
        'file' => 'O arquivo de :attribute pode ter no máximo :max KB.',
        'numeric' => 'O campo :attribute pode ser no máximo :max.',
        'string' => 'O campo :attribute pode ter no máximo :max caracteres.',
    ],
    'mimes' => 'O campo :attribute aceita apenas: :values.',
    'min' => [
        'array' => 'O campo :attribute precisa de pelo menos :min item.',
        'numeric' => 'O campo :attribute deve ser no mínimo :min.',
        'string' => 'O campo :attribute precisa de pelo menos :min caracteres.',
    ],
    'password' => [
        'letters' => 'O campo :attribute precisa ter pelo menos uma letra.',
        'numbers' => 'O campo :attribute precisa ter pelo menos um número.',
    ],
    'regex' => 'O formato do campo :attribute é inválido.',
    'required' => 'Preencha o campo :attribute.',
    'size' => [
        'string' => 'O campo :attribute deve ter :size caracteres.',
    ],
    'string' => 'O campo :attribute deve ser um texto.',
    'unique' => 'Este valor de :attribute já está em uso.',
    'uploaded' => 'Não foi possível enviar o arquivo de :attribute.',
    'url' => 'O campo :attribute deve ser um endereço começando com https://.',

    'attributes' => [
        'alt' => 'descrição da foto',
        'bairro' => 'bairro',
        'categoria_id' => 'ambiente',
        'cep' => 'CEP',
        'descricao' => 'descrição',
        'endereco' => 'rua ou avenida',
        'foto' => 'foto',
        'horario_atendimento' => 'horário de atendimento',
        'maps_url' => 'link do Google Maps',
        'mensagem_whatsapp' => 'mensagem do WhatsApp',
        'name' => 'nome',
        'numero' => 'número',
        'password' => 'senha',
        'produtos_orcamento' => 'produtos do orçamento',
        'produtos_orcamento.*' => 'produto do orçamento',
        'titulo' => 'título',
    ],
];
