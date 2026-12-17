<?php

namespace App\Http\Requests;

use App\Services\HtmlService;
use Illuminate\Foundation\Http\FormRequest;

class PostRequest extends FormRequest
{
    private const CONTEUDO_MAXIMO = 100000;

    protected function prepareForValidation(): void
    {
        $html = $this->input('conteudo');

        // Grande demais passa direto: a regra "max" recusa sem gastar tempo limpando.
        if (! is_string($html) || mb_strlen($html) > self::CONTEUDO_MAXIMO) {
            return;
        }

        $html = app(HtmlService::class)->limpar($html);
        $vazio = trim(strip_tags($html)) === '' && ! str_contains($html, '<img');

        $this->merge(['conteudo' => $vazio ? '' : $html]);
    }

    public function rules(): array
    {
        // A capa é obrigatória só no cadastro.
        $obrigatoria = $this->route('post') ? 'nullable' : 'required';

        return [
            'categoria_id' => ['required', 'integer', 'exists:categorias_blog,id'],
            'titulo' => ['required', 'string', 'max:150'],
            'resumo' => ['required', 'string', 'max:255'],
            'conteudo' => ['required', 'string', 'max:'.self::CONTEUDO_MAXIMO],
            'foto' => [$obrigatoria, 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192', 'dimensions:max_width=5000,max_height=5000'],
            'foto_alt' => ['nullable', 'string', 'max:255'],
            'publicado_em' => ['required', 'date_format:Y-m-d'],
            'ativo' => ['required', 'boolean'],
        ];
    }
}
