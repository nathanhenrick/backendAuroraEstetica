<?php

namespace Database\Seeders;

use App\Models\Servico;
use App\Services\ImagemService;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class ServicoSeeder extends Seeder
{
    public function run(ImagemService $imagens): void
    {
        if (Servico::query()->exists()) {
            return;
        }

        $servicos = [
            ['Harmonização facial', 'Planejamento das proporções e do equilíbrio do rosto.'],
            ['Preenchimento', 'Volume ou contorno em pontos específicos do rosto.'],
            ['Rinomodelação', 'Contorno do nariz com preenchedor, sem cirurgia.'],
            ['Botox', 'Toxina botulínica para as linhas de expressão.'],
            ['Bioestimulador de colágeno', 'Estímulo à produção de colágeno pela pele.'],
            ['Remoção de tatuagem', 'Técnica para clarear ou remover o pigmento.'],
            ['Fotodepilação', 'Depilação com luz para reduzir o crescimento dos pelos.'],
            ['Cílios', 'Desenho, curvatura e realce dos cílios.'],
        ];

        foreach ($servicos as $i => [$titulo, $descricao]) {
            $foto = new UploadedFile(database_path('seeders/fotos/placeholder.png'), 'placeholder.png', 'image/png', null, true);

            Servico::create([
                'titulo' => $titulo,
                'slug' => Str::slug($titulo),
                'descricao' => $descricao,
                'mensagem_whatsapp' => "Olá! Gostaria de um orçamento de {$titulo}.",
                'foto' => $imagens->salvar($foto, 'servicos'),
                'foto_alt' => $titulo,
                'foto_posicao' => '50% 50%',
                'ordem' => $i + 1,
                'ativo' => true,
                'destaque_home' => $i < 4,
            ]);
        }
    }
}
