<?php

namespace App\Models;

use App\Traits\LimpaCachePublico;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Um registro só: os textos e fotos das páginas que o painel pode mudar. */
#[Fillable([
    'hero_titulo', 'hero_texto', 'hero_foto', 'sobre_titulo', 'sobre_descricao',
    'atendimento_foto', 'venha_foto', 'sobre_foto',
    'instagram_foto_1', 'instagram_foto_2', 'instagram_foto_3', 'instagram_foto_4', 'instagram_foto_5',
    'sobre_h1', 'sobre_historia_titulo', 'sobre_historia_texto', 'sobre_atende_titulo', 'sobre_atende_nome',
    'quem_somos', 'quem_somos_foto', 'quem_somos_foto_alt', 'o_que_fazemos', 'passos', 'procedimentos_scroll',
])]
class TextoSite extends Model
{
    use LimpaCachePublico;

    protected $table = 'textos_site';

    protected function casts(): array
    {
        return ['o_que_fazemos' => 'array', 'passos' => 'array'];
    }
}
