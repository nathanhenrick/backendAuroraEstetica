<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmpresaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'nome' => $this->nome,
            'cnpj' => $this->cnpj,
            'telefone' => $this->telefone,
            'whatsapp' => $this->whatsapp,
            'instagram' => $this->instagram,
            'email' => $this->email,
            'endereco' => $this->endereco,
            'numero' => $this->numero,
            'bairro' => $this->bairro,
            'cidade' => $this->cidade,
            'estado' => $this->estado,
            'cep' => $this->cep,
            'horario_atendimento' => $this->horario_atendimento,
            'maps_url' => $this->maps_url,
            'produtos_orcamento' => $this->produtos_orcamento ?? [],
            // Público de propósito: o ID do Analytics aparece no código de qualquer site que o usa.
            'google_analytics_id' => $this->google_analytics_id,
        ];
    }
}
