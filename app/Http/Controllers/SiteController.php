<?php

namespace App\Http\Controllers;

use App\Http\Resources\CategoriaGaleriaResource;
use App\Http\Resources\EmpresaResource;
use App\Http\Resources\PerguntaResource;
use App\Http\Resources\PostResource;
use App\Http\Resources\ServicoResource;
use App\Http\Resources\TextoSiteResource;
use App\Models\CategoriaGaleria;
use App\Models\Empresa;
use App\Models\Pergunta;
use App\Models\Post;
use App\Models\Servico;
use App\Models\TextoSite;
use App\Services\ImagemService;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

/** Rotas públicas, somente leitura, usadas pelo site. */
class SiteController extends Controller
{
    private const CACHE_SEGUNDOS = 300;

    public function empresa(): JsonResponse
    {
        return $this->responder('empresa', fn () => new EmpresaResource(Empresa::query()->firstOrFail()));
    }

    // O placeholder do seeder sai como null, e o site mostra a imagem do design. Nada é gravado.
    public function textos(ImagemService $imagens): JsonResponse
    {
        return $this->responder('textos', function () use ($imagens) {
            $textos = TextoSite::query()->firstOrFail();
            $textos->hero_foto = $imagens->semPlaceholder($textos->hero_foto);
            $textos->quem_somos_foto = $imagens->semPlaceholder($textos->quem_somos_foto);

            return new TextoSiteResource($textos);
        });
    }

    public function servicos(ImagemService $imagens): JsonResponse
    {
        return $this->responder('servicos', fn () => ServicoResource::collection(
            Servico::query()->where('ativo', true)->ordenado()->get()
                ->each(fn (Servico $servico) => $servico->foto = $imagens->semPlaceholder($servico->foto))
        ));
    }

    public function galeria(): JsonResponse
    {
        return $this->responder('galeria', fn () => CategoriaGaleriaResource::collection(
            CategoriaGaleria::query()
                ->whereHas('fotos', fn ($q) => $q->where('ativo', true))
                ->with(['fotos' => fn ($q) => $q->where('ativo', true)->ordenado()])
                ->ordenado()
                ->get()
        ));
    }

    public function perguntas(): JsonResponse
    {
        return $this->responder('perguntas', fn () => PerguntaResource::collection(
            Pergunta::query()->where('ativo', true)->ordenado()->get()
        ));
    }

    /** ponytail: devolve todos os resumos e o site mostra aos poucos; paginar se passar de centenas. */
    public function posts(): JsonResponse
    {
        return $this->responder('posts', fn () => PostResource::collection(
            Post::query()
                ->select(['id', 'categoria_id', 'titulo', 'slug', 'resumo', 'foto', 'foto_alt', 'publicado_em', 'ativo'])
                ->publicado()
                ->with('categoria')
                ->recente()
                ->get()
        ));
    }

    public function post(string $slug): PostResource
    {
        return new PostResource(Post::query()->publicado()->with('categoria')->where('slug', $slug)->firstOrFail());
    }

    /** O cache guarda só o JSON já montado (arrays), nunca objetos. */
    private function responder(string $chave, Closure $recurso): JsonResponse
    {
        $dados = Cache::remember(
            "publico:{$chave}",
            self::CACHE_SEGUNDOS,
            fn () => $recurso()->response()->getData(true),
        );

        return response()->json($dados);
    }
}
