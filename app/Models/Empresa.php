<?php

namespace App\Models;

use App\Traits\LimpaCachePublico;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'nome', 'cnpj', 'telefone', 'whatsapp', 'instagram', 'email', 'endereco', 'numero', 'bairro',
    'cidade', 'estado', 'cep', 'horario_atendimento', 'maps_url', 'produtos_orcamento',
])]
class Empresa extends Model
{
    use LimpaCachePublico;

    protected function casts(): array
    {
        return ['produtos_orcamento' => 'array'];
    }
}
