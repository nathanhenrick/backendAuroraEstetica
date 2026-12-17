<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ServicoRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'titulo' => ['required', 'string', 'max:120'],
            'descricao' => ['required', 'string', 'max:255'],
            'mensagem_whatsapp' => ['required', 'string', 'max:500'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192', 'dimensions:max_width=5000,max_height=5000'],
            'foto_alt' => ['nullable', 'string', 'max:255'],
            'foto_posicao' => ['nullable', 'string', 'max:20', 'regex:/^\d{1,3}% \d{1,3}%$/'],
            'ordem' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'ativo' => ['required', 'boolean'],
            'destaque_home' => ['required', 'boolean'],
        ];
    }
}
