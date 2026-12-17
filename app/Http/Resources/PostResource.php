<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class PostResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'categoria_id' => $this->categoria_id,
            'categoria_nome' => $this->whenLoaded('categoria', fn () => $this->categoria->nome),
            'categoria' => $this->whenLoaded('categoria', fn () => $this->categoria->only('nome', 'slug', 'ordem')),
            'titulo' => $this->titulo,
            'slug' => $this->slug,
            'resumo' => $this->resumo,
            // A listagem não carrega o texto, que é a parte pesada.
            'conteudo' => $this->whenHas('conteudo'),
            'foto_url' => Storage::disk('public')->url($this->foto),
            'foto_alt' => $this->foto_alt,
            'publicado_em' => $this->publicado_em->toDateString(),
            'ativo' => $this->ativo,
        ];
    }
}
