<?php

namespace App\Http\Controllers;

use App\Http\Requests\FotoGaleriaRequest;
use App\Http\Resources\FotoGaleriaResource;
use App\Models\FotoGaleria;
use App\Services\ImagemService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Arr;

class FotoGaleriaController extends Controller
{
    public function __construct(private readonly ImagemService $imagens) {}

    public function index(): AnonymousResourceCollection
    {
        return FotoGaleriaResource::collection(FotoGaleria::query()->with('categoria')->ordenado()->get());
    }

    public function show(FotoGaleria $foto): FotoGaleriaResource
    {
        return new FotoGaleriaResource($foto->load('categoria'));
    }

    public function store(FotoGaleriaRequest $request): JsonResponse
    {
        $foto = FotoGaleria::create($this->dados($request));

        return (new FotoGaleriaResource($foto))->response()->setStatusCode(201);
    }

    public function update(FotoGaleriaRequest $request, FotoGaleria $foto): FotoGaleriaResource
    {
        $antiga = $foto->arquivo;
        $foto->update($this->dados($request));

        if ($request->hasFile('foto')) {
            $this->imagens->apagar($antiga);
        }

        return new FotoGaleriaResource($foto);
    }

    public function destroy(FotoGaleria $foto): JsonResponse
    {
        $foto->delete();
        $this->imagens->apagar($foto->arquivo);

        return response()->json(['message' => 'Foto removida.']);
    }

    private function dados(FotoGaleriaRequest $request): array
    {
        $dados = Arr::except($request->validated(), 'foto');
        $dados['ordem'] ??= 0;

        if ($request->hasFile('foto')) {
            $dados['arquivo'] = $this->imagens->salvar($request->file('foto'), 'galeria');
        }

        return $dados;
    }
}
