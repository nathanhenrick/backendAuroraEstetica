<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        ['nome' => $nome, 'email' => $email, 'senha' => $senha] = config('clinica.admin');

        if (! $email || ! $senha) {
            $this->command?->warn('ADMIN_EMAIL e ADMIN_PASSWORD vazios no .env: nenhum administrador criado.');

            return;
        }

        User::query()->firstOrCreate(['email' => $email], ['name' => $nome, 'password' => $senha]);
    }
}
