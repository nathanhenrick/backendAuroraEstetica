<?php

namespace App\Http\Controllers;

use App\Http\Requests\ServicoRequest;
use App\Http\Resources\ServicoResource;
use App\Models\Servico;
use App\Services\ImagemService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class ServicoController extends Controller
{
    public function __construct(private readonly ImagemService $imagens) {}

    public function index(): AnonymousResourceCollection
    {
        return ServicoResource::collection(Servico::query()->ordenado()->get());
    }

    public function show(Servico $servico): ServicoResource
    {
        return new ServicoResource($servico);
    }

    public function store(ServicoRequest $request): JsonResponse
    {
        $dados = $this->dados($request);
        $dados['slug'] = $this->slugLivre($dados['titulo']);

        return (new ServicoResource(Servico::create($dados)))->response()->setStatusCode(201);
    }

    public function update(ServicoRequest $request, Servico $servico): ServicoResource
    {
        $antiga = $servico->foto;
        $servico->update($this->dados($request));

        if ($request->hasFile('foto')) {
            $this->imagens->apagar($antiga);
        }

        return new ServicoResource($servico);
    }

    public function destroy(Servico $servico): JsonResponse
    {
        $servico->delete();
        $this->imagens->apagar($servico->foto);

        return response()->json(['message' => 'Serviço removido.']);
    }

    private function dados(ServicoRequest $request): array
    {
        $dados = Arr::except($request->validated(), 'foto');
        $dados['ordem'] ??= 0;
        $dados['foto_posicao'] ??= '50% 50%';

        if ($request->hasFile('foto')) {
            $dados['foto'] = $this->imagens->salvar($request->file('foto'), 'servicos');
        }

        return $dados;
    }

    private function slugLivre(string $titulo): string
    {
        $base = Str::slug($titulo) ?: 'servico';
        $slug = $base;

        for ($n = 2; Servico::query()->where('slug', $slug)->exists(); $n++) {
            $slug = "{$base}-{$n}";
        }

        return $slug;
    }
}
