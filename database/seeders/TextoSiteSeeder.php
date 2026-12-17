<?php

namespace Database\Seeders;

use App\Models\TextoSite;
use App\Services\ImagemService;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;

class TextoSiteSeeder extends Seeder
{
    public function run(ImagemService $imagens): void
    {
        if (TextoSite::query()->exists()) {
            return;
        }

        $foto = fn () => $imagens->salvar(
            new UploadedFile(database_path('seeders/fotos/placeholder.png'), 'placeholder.png', 'image/png', null, true),
            'paginas',
        );
        $itens = fn (array $lista) => array_map(fn (array $i) => ['titulo' => $i[0], 'texto' => $i[1]], $lista);

        TextoSite::create([
            'hero_titulo' => 'Naturalidade e segurança em cada detalhe',
            'hero_texto' => 'Harmonização facial e estética em Umuarama há mais de 15 anos.',
            'hero_foto' => $foto(),
            'sobre_titulo' => 'Sobre a Clínica Arte Estética',
            'sobre_descricao' => '<p>A Clínica Arte Estética trabalha com harmonização facial e procedimentos estéticos em Umuarama há mais de 15 anos.</p>',
            'sobre_h1' => 'Naturalidade <em>e Segurança</em>',
            'sobre_historia_titulo' => 'Uma história de <em>mais de 15 anos</em>',
            'sobre_historia_texto' => '<p>A Clínica Arte Estética atende em Umuarama, na Zona IV, com harmonização facial e procedimentos estéticos. São mais de 15 anos de trabalho, com naturalidade e segurança em cada detalhe.</p>',
            'sobre_atende_titulo' => 'Quem <em>atende</em>',
            'sobre_atende_nome' => 'Dra. Artemizia',
            'quem_somos' => '<p>Harmonização facial, botox, preenchimentos, rinomodelação e bioestimulador de colágeno, em Umuarama. A conversa começa pelo WhatsApp e a indicação de cada procedimento é feita em avaliação.</p>',
            'quem_somos_foto' => $foto(),
            'quem_somos_foto_alt' => 'Clínica Arte Estética',
            'o_que_fazemos' => $itens([
                ['Harmonização facial', 'Procedimentos para o rosto, planejados após avaliação individual.'],
                ['Preenchimento', 'Preenchimento em áreas do rosto, conforme indicação.'],
                ['Rinomodelação', 'Procedimento não cirúrgico na região do nariz.'],
                ['Botox', 'Aplicação de toxina botulínica, conforme indicação profissional.'],
                ['Bioestimulador de colágeno', 'Aplicação para estimular a produção de colágeno.'],
                ['Remoção de tatuagem', 'Sessões para clareamento ou remoção de tatuagem.'],
                ['Fotodepilação', 'Sessões para redução dos pelos com luz.'],
                ['Cílios', 'Procedimentos estéticos para os cílios.'],
            ]),
            'passos' => $itens([
                ['Entre em contato', 'Fale com a clínica para tirar dúvidas iniciais e pedir um horário.'],
                ['Avaliação', 'O seu caso é avaliado individualmente, com atenção ao histórico de saúde.'],
                ['Planejamento', 'Você recebe as informações sobre o procedimento, os cuidados, os riscos e o valor antes de decidir.'],
                ['Procedimento e acompanhamento', 'O procedimento é realizado na data combinada, com orientações para o período seguinte.'],
            ]),
        ]);
    }
}
