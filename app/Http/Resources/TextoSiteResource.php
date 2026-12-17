<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class TextoSiteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'hero_titulo' => $this->hero_titulo,
            'hero_texto' => $this->hero_texto,
            'hero_foto_url' => $this->url($this->hero_foto),
            'sobre_titulo' => $this->sobre_titulo,
            'sobre_descricao' => $this->sobre_descricao,
            'sobre_h1' => $this->sobre_h1,
            'sobre_historia_titulo' => $this->sobre_historia_titulo,
            'sobre_historia_texto' => $this->sobre_historia_texto,
            'sobre_atende_titulo' => $this->sobre_atende_titulo,
            'sobre_atende_nome' => $this->sobre_atende_nome,
            'quem_somos' => $this->quem_somos,
            'quem_somos_foto_url' => $this->url($this->quem_somos_foto),
            'quem_somos_foto_alt' => $this->quem_somos_foto_alt,
            'o_que_fazemos' => $this->o_que_fazemos,
            'passos' => $this->passos,
            'procedimentos_scroll' => $this->procedimentos_scroll ?? 'alternado',
        ];
    }

    private function url(?string $caminho): ?string
    {
        return $caminho ? Storage::disk('public')->url($caminho) : null;
    }
}
