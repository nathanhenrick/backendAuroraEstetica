<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FotoGaleriaRequest extends FormRequest
{
    public function rules(): array
    {
        // A imagem é obrigatória só no cadastro.
        $obrigatoria = $this->route('foto') ? 'nullable' : 'required';

        return [
            'categoria_id' => ['required', 'integer', 'exists:categorias_galeria,id'],
            'foto' => [$obrigatoria, 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192', 'dimensions:max_width=5000,max_height=5000'],
            'alt' => ['required', 'string', 'max:255'],
            'legenda' => ['nullable', 'string', 'max:60'],
            'ordem' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'ativo' => ['required', 'boolean'],
            'destaque_home' => ['required', 'boolean'],
        ];
    }
}
