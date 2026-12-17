<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoriaBlogRequest;
use App\Http\Resources\CategoriaBlogResource;
use App\Models\CategoriaBlog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Str;

class CategoriaBlogController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return CategoriaBlogResource::collection(CategoriaBlog::query()->withCount('posts')->ordenado()->get());
    }

    public function show(CategoriaBlog $categoria): CategoriaBlogResource
    {
        return new CategoriaBlogResource($categoria->loadCount('posts'));
    }

    public function store(CategoriaBlogRequest $request): JsonResponse
    {
        $categoria = CategoriaBlog::create($this->dados($request));

        return (new CategoriaBlogResource($categoria))->response()->setStatusCode(201);
    }

    public function update(CategoriaBlogRequest $request, CategoriaBlog $categoria): CategoriaBlogResource
    {
        $categoria->update($this->dados($request));

        return new CategoriaBlogResource($categoria);
    }

    public function destroy(CategoriaBlog $categoria): JsonResponse
    {
        if ($categoria->posts()->exists()) {
            return response()->json(['message' => 'Mova ou apague os posts desta categoria antes de removê-la.'], 422);
        }

        $categoria->delete();

        return response()->json(['message' => 'Categoria removida.']);
    }

    private function dados(CategoriaBlogRequest $request): array
    {
        $dados = $request->validated();
        $dados['ordem'] ??= 0;
        $dados['slug'] = Str::slug($dados['nome']);

        return $dados;
    }
}
