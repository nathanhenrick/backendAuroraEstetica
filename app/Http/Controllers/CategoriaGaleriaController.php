<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoriaGaleriaRequest;
use App\Http\Resources\CategoriaGaleriaResource;
use App\Models\CategoriaGaleria;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Str;

class CategoriaGaleriaController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return CategoriaGaleriaResource::collection(
            CategoriaGaleria::query()->withCount('fotos')->ordenado()->get()
        );
    }

    public function show(CategoriaGaleria $categoria): CategoriaGaleriaResource
    {
        return new CategoriaGaleriaResource($categoria->loadCount('fotos'));
    }

    public function store(CategoriaGaleriaRequest $request): JsonResponse
    {
        $categoria = CategoriaGaleria::create($this->dados($request));

        return (new CategoriaGaleriaResource($categoria))->response()->setStatusCode(201);
    }

    public function update(CategoriaGaleriaRequest $request, CategoriaGaleria $categoria): CategoriaGaleriaResource
    {
        $categoria->update($this->dados($request));

        return new CategoriaGaleriaResource($categoria);
    }

    public function destroy(CategoriaGaleria $categoria): JsonResponse
    {
        if ($categoria->fotos()->exists()) {
            return response()->json(['message' => 'Mova ou apague as fotos desta categoria antes de removê-la.'], 422);
        }

        $categoria->delete();

        return response()->json(['message' => 'Categoria removida.']);
    }

    private function dados(CategoriaGaleriaRequest $request): array
    {
        $dados = $request->validated();
        $dados['ordem'] ??= 0;
        $dados['slug'] = Str::slug($dados['nome']);

        return $dados;
    }
}
