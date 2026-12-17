<?php

return [
    // Administrador criado pelo seeder. Sem e-mail e senha no .env, nenhum usuário é criado.
    'admin' => [
        'nome' => env('ADMIN_NOME', 'Administrador'),
        'email' => env('ADMIN_EMAIL'),
        'senha' => env('ADMIN_PASSWORD'),
    ],

    'token_horas' => 12,

    // IPs do servidor do site em produção, separados por vírgula.
    'proxies' => env('TRUSTED_PROXIES'),
];
