<?php

namespace App\Http\Controllers;

use App\Models\Empresa;
use App\Services\AvaliacoesGoogleService;
use App\Services\GoogleAnalyticsService;
use App\Services\InstagramService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Google Analytics, avaliações do Google e Instagram: leitura para o site e configuração para o painel. */
class IntegracaoController extends Controller
{
    // As duas leituras públicas respondem 200 com lista vazia quando não há credencial ou o serviço falha.
    public function avaliacoes(AvaliacoesGoogleService $avaliacoes): JsonResponse
    {
        return response()->json(['data' => $avaliacoes->listar()]);
    }

    public function instagram(InstagramService $instagram): JsonResponse
    {
        return response()->json(['data' => $instagram->listar()]);
    }

    public function show(Request $request, AvaliacoesGoogleService $avaliacoes, InstagramService $instagram, GoogleAnalyticsService $analytics): JsonResponse
    {
        return response()->json(['data' => [
            'google_analytics_id' => Empresa::query()->value('google_analytics_id'),
            // Só se está configurado ou não: as credenciais nunca saem do servidor.
            'avaliacoes' => $avaliacoes->configurado(),
            'instagram' => $instagram->configurado(),
            'analytics' => $analytics->resumo($request->integer('dias', 30)),
        ]]);
    }

    public function update(Request $request): JsonResponse
    {
        $dados = $request->validate(
            ['google_analytics_id' => ['nullable', 'string', 'max:30', 'regex:/^G-[A-Z0-9]+$/i']],
            ['google_analytics_id.regex' => 'O ID do Analytics começa com G-, por exemplo G-AB12CD34EF.'],
        );

        $empresa = Empresa::query()->firstOrFail();
        $empresa->google_analytics_id = isset($dados['google_analytics_id']) ? strtoupper($dados['google_analytics_id']) : null;
        $empresa->save();

        return response()->json(['data' => ['google_analytics_id' => $empresa->google_analytics_id]]);
    }
}
