<?php

namespace Database\Seeders;

use App\Models\Empresa;
use Illuminate\Database\Seeder;

class EmpresaSeeder extends Seeder
{
    public function run(): void
    {
        if (Empresa::query()->exists()) {
            return;
        }

        // Dados ainda não informados pela clínica ficam vazios ou null, para preencher no painel.
        Empresa::create([
            'nome' => 'Clínica Aurora Estética',
            'telefone' => '',
            'whatsapp' => '44900000000',
            'instagram' => 'estetica.aurora.projeto',
            'endereco' => 'Rua das Flores',
            'numero' => '123',
            'bairro' => 'Centro',
            'cidade' => 'Pérola',
            'estado' => 'PR',
            'cep' => '',
            'horario_atendimento' => "Segunda-feira: 09:00 às 18:00\nTerça a sexta: 09:00 às 19:00\nSábado: 09:00 às 13:00\nDomingo: fechado",
            'maps_url' => null,
            'produtos_orcamento' => [
                'Harmonização facial', 'Preenchimento', 'Rinomodelação', 'Botox',
                'Bioestimulador de colágeno', 'Remoção de tatuagem', 'Fotodepilação', 'Cílios',
            ],
        ]);
    }
}
