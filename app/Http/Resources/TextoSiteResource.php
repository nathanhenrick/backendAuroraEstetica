<?php

namespace App\Http\Resources;

use App\Services\ImagemService;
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
            'atendimento_foto_url' => $this->url($this->atendimento_foto),
            'venha_foto_url' => $this->url($this->venha_foto),
            'sobre_foto_url' => $this->url($this->sobre_foto),
            'instagram_foto_1_url' => $this->url($this->instagram_foto_1),
            'instagram_foto_2_url' => $this->url($this->instagram_foto_2),
            'instagram_foto_3_url' => $this->url($this->instagram_foto_3),
            'instagram_foto_4_url' => $this->url($this->instagram_foto_4),
            'instagram_foto_5_url' => $this->url($this->instagram_foto_5),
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
        // O placeholder do seeder conta como sem foto: site e painel mostram a imagem do design.
        $caminho = app(ImagemService::class)->semPlaceholder($caminho);

        return $caminho ? Storage::disk('public')->url($caminho) : null;
    }
}
