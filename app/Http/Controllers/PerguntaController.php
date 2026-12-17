<?php

namespace App\Http\Controllers;

use App\Http\Requests\PerguntaRequest;
use App\Http\Resources\PerguntaResource;
use App\Models\Pergunta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PerguntaController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return PerguntaResource::collection(Pergunta::query()->ordenado()->get());
    }

    public function show(Pergunta $pergunta): PerguntaResource
    {
        return new PerguntaResource($pergunta);
    }

    public function store(PerguntaRequest $request): JsonResponse
    {
        $pergunta = Pergunta::create($this->dados($request));

        return (new PerguntaResource($pergunta))->response()->setStatusCode(201);
    }

    public function update(PerguntaRequest $request, Pergunta $pergunta): PerguntaResource
    {
        $pergunta->update($this->dados($request));

        return new PerguntaResource($pergunta);
    }

    public function destroy(Pergunta $pergunta): JsonResponse
    {
        $pergunta->delete();

        return response()->json(['message' => 'Pergunta removida.']);
    }

    private function dados(PerguntaRequest $request): array
    {
        $dados = $request->validated();
        $dados['ordem'] ??= 0;

        return $dados;
    }
}
