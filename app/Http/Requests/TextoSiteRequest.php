<?php

namespace App\Http\Requests;

use App\Services\HtmlService;
use Illuminate\Foundation\Http\FormRequest;

class TextoSiteRequest extends FormRequest
{
    private const MAXIMO = 20000;

    /** Campos do Quill que o site põe dentro de um título: ficam numa linha só, sem <p>. */
    private const TITULOS = ['sobre_h1', 'sobre_historia_titulo', 'sobre_atende_titulo', 'sobre_atende_nome'];

    private const PARAGRAFOS = ['sobre_descricao', 'sobre_historia_texto', 'quem_somos'];

    protected function prepareForValidation(): void
    {
        foreach ([...self::TITULOS, ...self::PARAGRAFOS] as $campo) {
            $html = $this->input($campo);

            if (! is_string($html) || mb_strlen($html) > self::MAXIMO) {
                continue;
            }

            $html = app(HtmlService::class)->limpar($html);

            if (in_array($campo, self::TITULOS, true)) {
                $html = preg_replace('#</(p|h2|h3|li|blockquote)>\s*<(p|h2|h3|li|blockquote)>#', '<br>', $html);
                $html = trim(strip_tags($html, ['em', 'strong', 'u', 's', 'br']));
            }

            $this->merge([$campo => trim(strip_tags($html)) === '' ? '' : $html]);
        }
    }

    public function rules(): array
    {
        $foto = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192', 'dimensions:max_width=5000,max_height=5000'];

        return [
            'hero_titulo' => ['required', 'string', 'max:120'],
            'hero_texto' => ['required', 'string', 'max:300'],
            'hero_foto' => $foto,
            'atendimento_foto' => $foto,
            'venha_foto' => $foto,
            'sobre_foto' => $foto,
            'instagram_foto_1' => $foto,
            'instagram_foto_2' => $foto,
            'instagram_foto_3' => $foto,
            'instagram_foto_4' => $foto,
            'instagram_foto_5' => $foto,
            'sobre_titulo' => ['required', 'string', 'max:120'],
            'sobre_descricao' => ['required', 'string', 'max:'.self::MAXIMO],
            'sobre_h1' => ['required', 'string', 'max:'.self::MAXIMO],
            'sobre_historia_titulo' => ['required', 'string', 'max:'.self::MAXIMO],
            'sobre_historia_texto' => ['required', 'string', 'max:'.self::MAXIMO],
            'sobre_atende_titulo' => ['required', 'string', 'max:'.self::MAXIMO],
            'sobre_atende_nome' => ['required', 'string', 'max:'.self::MAXIMO],
            'quem_somos' => ['required', 'string', 'max:'.self::MAXIMO],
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
