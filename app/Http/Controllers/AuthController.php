<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Resources\UsuarioResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        $usuario = User::query()->where('email', $request->validated('email'))->first();

        // Sem usuário também gasta o tempo de um hash: a demora não revela quais e-mails existem.
        if (! $usuario) {
            Hash::make($request->validated('senha'));
        }

        if (! $usuario || ! Hash::check($request->validated('senha'), $usuario->password)) {
            return response()->json(['message' => 'E-mail ou senha incorretos.'], 401);
        }

        $usuario->tokens()->where('expires_at', '<', now())->delete();
        $token = $usuario->createToken('painel', ['*'], now()->addHours(config('clinica.token_horas')));

        return response()->json(['data' => [
            'user' => new UsuarioResource($usuario),
            'token' => $token->plainTextToken,
        ]]);
    }

    public function me(Request $request): UsuarioResource
    {
        return new UsuarioResource($request->user());
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Sessão encerrada.']);
    }
}
