<?php

namespace Database\Seeders;

use App\Models\Pergunta;
use Illuminate\Database\Seeder;

class PerguntaSeeder extends Seeder
{
    public function run(): void
    {
        if (Pergunta::query()->exists()) {
            return;
        }

        $perguntas = [
            'Os procedimentos doem?' => 'Depende do procedimento, da região e da sensibilidade de cada pessoa. Em muitos casos pode haver desconforto. Converse na avaliação sobre o que esperar e sobre formas de reduzir o incômodo.',
            'Quanto tempo leva a recuperação?' => 'Varia conforme o procedimento e o organismo. Inchaço, vermelhidão ou pequenos roxos podem ocorrer. O prazo para o seu caso é passado na avaliação.',
            'Quais cuidados devo ter depois?' => 'As orientações são dadas para cada procedimento. Em geral podem incluir evitar sol, calor, exercício intenso ou tocar na região por um período. Siga o que a profissional indicar.',
            'Existem contraindicações?' => 'Sim. Gravidez, amamentação, alergias, infecções na região, algumas doenças e o uso de certos medicamentos podem contraindicar ou adiar um procedimento. Informe todo o seu histórico de saúde na avaliação.',
            'Preciso de avaliação antes?' => 'Sim. A indicação de qualquer procedimento depende de avaliação profissional individual.',
            'Quantas sessões são necessárias?' => 'Depende do procedimento e do caso. Alguns são feitos em uma sessão, outros pedem várias. O planejamento é conversado na avaliação.',
            'E se eu notar algo diferente depois?' => 'Fale com a clínica assim que notar. Se houver dor forte, alteração na cor da pele, mudança na visão ou dificuldade para respirar, procure atendimento médico de urgência.',
            'Como peço um orçamento?' => 'Fale com a clínica pelos canais informados no site. Diga qual procedimento você procura, ou conte o que gostaria de avaliar.',
        ];

        $ordem = 0;
        foreach ($perguntas as $pergunta => $resposta) {
            $ordem++;
            Pergunta::create([
                'pergunta' => $pergunta,
                'resposta' => $resposta,
                'ordem' => $ordem,
                'ativo' => true,
                'destaque_home' => $ordem <= 4,
            ]);
        }
    }
}
