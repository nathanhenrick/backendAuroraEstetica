<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PerguntaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'pergunta' => $this->pergunta,
            'resposta' => $this->resposta,
            'ordem' => $this->ordem,
            'ativo' => $this->ativo,
            'destaque_home' => $this->destaque_home,
        ];
    }
}
