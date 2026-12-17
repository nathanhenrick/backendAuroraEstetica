<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TextoSiteRequest extends FormRequest
{
    public function rules(): array
    {
        $foto = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192', 'dimensions:max_width=5000,max_height=5000'];

        return [
            'hero_titulo' => ['required', 'string', 'max:120'],
            'hero_texto' => ['required', 'string', 'max:300'],
            'hero_foto' => $foto,
            'sobre_titulo' => ['required', 'string', 'max:120'],
            'sobre_descricao' => ['required', 'string', 'max:255'],
            'quem_somos' => ['required', 'string', 'max:2000'],
            'quem_somos_foto' => $foto,
            'quem_somos_foto_alt' => ['required', 'string', 'max:255'],
            'o_que_fazemos' => ['required', 'array', 'min:1', 'max:30'],
            'o_que_fazemos.*.titulo' => ['required', 'string', 'max:80'],
            'o_que_fazemos.*.texto' => ['required', 'string', 'max:255'],
            // O desenho do passo a passo no site é uma linha: cabem de 2 a 4.
            'passos' => ['required', 'array', 'min:2', 'max:4'],
            'passos.*.titulo' => ['required', 'string', 'max:60'],
            'passos.*.texto' => ['required', 'string', 'max:255'],
            'procedimentos_scroll' => ['sometimes', 'required', 'in:alternado,direita,normal'],
        ];
    }
}
