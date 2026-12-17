<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class FotoGaleriaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'categoria_id' => $this->categoria_id,
            'categoria_nome' => $this->whenLoaded('categoria', fn () => $this->categoria->nome),
            'foto_url' => Storage::disk('public')->url($this->arquivo),
            'alt' => $this->alt,
            'legenda' => $this->legenda,
            'ordem' => $this->ordem,
            'ativo' => $this->ativo,
            'destaque_home' => $this->destaque_home,
        ];
    }
}
