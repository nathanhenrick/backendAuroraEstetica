<?php

namespace App\Models;

use App\Traits\LimpaCachePublico;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['pergunta', 'resposta', 'ordem', 'ativo', 'destaque_home'])]
class Pergunta extends Model
{
    use LimpaCachePublico;

    protected function casts(): array
    {
        return ['ativo' => 'boolean', 'destaque_home' => 'boolean', 'ordem' => 'integer'];
    }

    public function scopeOrdenado(Builder $query): void
    {
        $query->orderBy('ordem')->orderBy('id');
    }
}
