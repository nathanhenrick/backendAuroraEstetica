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
            'nome' => 'Clínica Arte Estética',
            'telefone' => '',
            'whatsapp' => '44999313940',
            'instagram' => 'dra.artemizia__harmonizacao',
            'endereco' => 'Av. Dr. Luís Teixeira Mendes',
            'numero' => '6188',
            'bairro' => 'Zona IV',
            'cidade' => 'Umuarama',
            'estado' => 'PR',
            'cep' => '',
            'horario_atendimento' => "Segunda-feira: 08:00 às 18:00\nTerça a sexta: 08:00 às 19:00\nSábado: 08:00 às 14:00\nDomingo: fechado",
            'maps_url' => null,
            'produtos_orcamento' => [
                'Harmonização facial', 'Preenchimento', 'Rinomodelação', 'Botox',
                'Bioestimulador de colágeno', 'Remoção de tatuagem', 'Fotodepilação', 'Cílios',
            ],
        ]);
    }
}
