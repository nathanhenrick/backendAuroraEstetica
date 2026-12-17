<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoriaGaleriaRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'nome' => [
                'required', 'string', 'max:60',
                Rule::unique('categorias_galeria', 'nome')->ignore($this->route('categoria')),
            ],
            'ordem' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }
}
