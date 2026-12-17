<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PerguntaRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'pergunta' => ['required', 'string', 'max:255'],
            'resposta' => ['required', 'string', 'max:2000'],
            'ordem' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'ativo' => ['required', 'boolean'],
            'destaque_home' => ['required', 'boolean'],
        ];
    }
}
