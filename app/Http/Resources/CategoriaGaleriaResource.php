<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoriaGaleriaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'slug' => $this->slug,
            'ordem' => $this->ordem,
            'total_fotos' => $this->whenCounted('fotos'),
            'fotos' => FotoGaleriaResource::collection($this->whenLoaded('fotos')),
        ];
    }
}
