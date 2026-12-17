<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class ServicoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'titulo' => $this->titulo,
            'slug' => $this->slug,
            'descricao' => $this->descricao,
            'mensagem_whatsapp' => $this->mensagem_whatsapp,
            'foto_url' => $this->foto ? Storage::disk('public')->url($this->foto) : null,
            'foto_alt' => $this->foto_alt,
            'foto_posicao' => $this->foto_posicao,
            'ordem' => $this->ordem,
            'ativo' => $this->ativo,
            'destaque_home' => $this->destaque_home,
        ];
    }
}
