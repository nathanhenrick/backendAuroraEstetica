<?php

namespace App\Http\Controllers;

use App\Http\Requests\TextoSiteRequest;
use App\Http\Resources\TextoSiteResource;
use App\Models\TextoSite;
use App\Services\ImagemService;
use Illuminate\Support\Arr;

class TextoSiteController extends Controller
{
    private const FOTOS = [
        'hero_foto', 'quem_somos_foto', 'atendimento_foto', 'venha_foto', 'sobre_foto',
        'instagram_foto_1', 'instagram_foto_2', 'instagram_foto_3', 'instagram_foto_4', 'instagram_foto_5',
    ];

    public function __construct(private readonly ImagemService $imagens) {}

    public function show(): TextoSiteResource
    {
        return new TextoSiteResource(TextoSite::query()->firstOrFail());
    }

    public function update(TextoSiteRequest $request): TextoSiteResource
    {
        $textos = TextoSite::query()->firstOrNew();
        $dados = Arr::except($request->validated(), self::FOTOS);
        $antigas = [];

        foreach (self::FOTOS as $campo) {
            if ($request->hasFile($campo)) {
                $antigas[] = $textos->{$campo};
                $dados[$campo] = $this->imagens->salvar($request->file($campo), 'paginas');
            }
        }

        // Só os dois campos que o site usa, na ordem enviada.
        foreach (['o_que_fazemos', 'passos'] as $lista) {
            $dados[$lista] = array_values(array_map(
                fn (array $item) => Arr::only($item, ['titulo', 'texto']),
                $dados[$lista],
            ));
        }

        $textos->fill($dados)->save();

        foreach ($antigas as $caminho) {
            $this->imagens->apagar($caminho);
        }

        return new TextoSiteResource($textos);
    }
}
