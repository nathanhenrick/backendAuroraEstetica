<?php

namespace App\Models;

use App\Traits\LimpaCachePublico;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['categoria_id', 'arquivo', 'alt', 'legenda', 'ordem', 'ativo', 'destaque_home'])]
class FotoGaleria extends Model
{
    use LimpaCachePublico;

    protected $table = 'fotos_galeria';

    protected function casts(): array
    {
        return [
            'categoria_id' => 'integer',
            'ativo' => 'boolean',
            'destaque_home' => 'boolean',
            'ordem' => 'integer',
        ];
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(CategoriaGaleria::class, 'categoria_id');
    }

    public function scopeOrdenado(Builder $query): void
    {
        $query->orderBy('ordem')->orderBy('id');
    }
}
