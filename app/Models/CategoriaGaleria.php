<?php

namespace App\Models;

use App\Traits\LimpaCachePublico;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nome', 'slug', 'ordem'])]
class CategoriaGaleria extends Model
{
    use LimpaCachePublico;

    protected $table = 'categorias_galeria';

    protected function casts(): array
    {
        return ['ordem' => 'integer'];
    }

    public function fotos(): HasMany
    {
        return $this->hasMany(FotoGaleria::class, 'categoria_id');
    }

    public function scopeOrdenado(Builder $query): void
    {
        $query->orderBy('ordem')->orderBy('id');
    }
}
