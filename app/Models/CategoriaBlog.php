<?php

namespace App\Models;

use App\Traits\LimpaCachePublico;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nome', 'slug', 'ordem'])]
class CategoriaBlog extends Model
{
    use LimpaCachePublico;

    protected $table = 'categorias_blog';

    protected function casts(): array
    {
        return ['ordem' => 'integer'];
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'categoria_id');
    }

    public function scopeOrdenado(Builder $query): void
    {
        $query->orderBy('ordem')->orderBy('id');
    }
}
