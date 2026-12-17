<?php

namespace App\Models;

use App\Traits\LimpaCachePublico;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['categoria_id', 'titulo', 'slug', 'resumo', 'conteudo', 'foto', 'foto_alt', 'publicado_em', 'ativo'])]
class Post extends Model
{
    use LimpaCachePublico;

    protected function casts(): array
    {
        return ['categoria_id' => 'integer', 'publicado_em' => 'date', 'ativo' => 'boolean'];
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(CategoriaBlog::class, 'categoria_id');
    }

    /** O que o site mostra: ativo e com a data de publicação já chegada (no horário do Brasil). */
    public function scopePublicado(Builder $query): void
    {
        $query->where('ativo', true)->whereDate('publicado_em', '<=', today('America/Sao_Paulo')->toDateString());
    }

    public function scopeRecente(Builder $query): void
    {
        $query->orderByDesc('publicado_em')->orderByDesc('id');
    }
}
