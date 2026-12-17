<?php

namespace App\Http\Controllers;

use App\Http\Requests\UsuarioRequest;
use App\Http\Resources\UsuarioResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UsuarioController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return UsuarioResource::collection(User::query()->orderBy('name')->get());
    }

    public function show(User $usuario): UsuarioResource
    {
        return new UsuarioResource($usuario);
    }

    public function store(UsuarioRequest $request): JsonResponse
    {
        return (new UsuarioResource(User::create($request->validated())))->response()->setStatusCode(201);
    }

    public function update(UsuarioRequest $request, User $usuario): UsuarioResource
    {
        $dados = $request->validated();

        if (empty($dados['password'])) {
            unset($dados['password']);
        }

        $usuario->update($dados);

        // Trocou a senha: derruba as outras sessões desse usuário.
        if (isset($dados['password'])) {
            $atual = $request->user()->currentAccessToken();
            $usuario->tokens()
                ->when($usuario->is($request->user()), fn ($q) => $q->whereKeyNot($atual->getKey()))
                ->delete();
        }

        return new UsuarioResource($usuario);
    }

    public function destroy(Request $request, User $usuario): JsonResponse
    {
        // Quem está logado não se apaga: assim sempre sobra pelo menos um administrador.
        if ($usuario->is($request->user())) {
            return response()->json(['message' => 'Você não pode remover o seu próprio usuário.'], 422);
        }

        $usuario->tokens()->delete();
        $usuario->delete();

        return response()->json(['message' => 'Usuário removido.']);
    }
}
