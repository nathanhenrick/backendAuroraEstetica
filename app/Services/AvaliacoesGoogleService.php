<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Avaliações da ficha da clínica no Google (Business Profile API). Mesma implementação do site da Climatiza.
 *
 * FALTA PARA FUNCIONAR (tudo no .env, ver .env.example):
 *   1. Acesso de gerente à ficha da clínica no Google (a Dra. adiciona em business.google.com > Usuários).
 *   2. Projeto no Google Cloud com a Business Profile API liberada. O Google aprova por formulário e pode levar dias:
 *      https://developers.google.com/my-business/content/prereqs
 *   3. Credencial OAuth: GOOGLE_PERFIL_CLIENT_ID e GOOGLE_PERFIL_CLIENT_SECRET.
 *   4. GOOGLE_PERFIL_REFRESH_TOKEN, gerado logando com a conta que gerencia a ficha (escopo business.manage).
 *   5. GOOGLE_PERFIL_ACCOUNT_ID e GOOGLE_PERFIL_LOCATION_ID (número da conta e da ficha).
 *
 * Enquanto faltar qualquer um, devolve lista vazia e o site não mostra a seção.
 * Só saem as de 5 estrelas, sem alterar o texto, guardadas por 2 dias (o Google permite no máximo 30).
 */
class AvaliacoesGoogleService
{
    private const CHAVE = 'avaliacoes-google';

    public function configurado(): bool
    {
        foreach (['client_id', 'client_secret', 'refresh_token', 'account_id', 'location_id'] as $campo) {
            if (! config("services.google_perfil.{$campo}")) {
                return false;
            }
        }

        return true;
    }

    public function listar(): array
    {
        $config = config('services.google_perfil');

        if (! $this->configurado()) {
            return [];
        }

        $guardado = Cache::get(self::CHAVE);
        if ($guardado !== null) {
            return $guardado;
        }

        try {
            $avaliacoes = $this->buscar($config);
            Cache::put(self::CHAVE, $avaliacoes, now()->addDays(2));
        } catch (Throwable $erro) {
            // Só a classe e o código: a mensagem da resposta pode trazer dados da credencial.
            Log::warning('Falha ao buscar avaliações no Google', ['erro' => $erro::class, 'codigo' => $erro->getCode()]);
            $avaliacoes = [];
            // Espera um pouco antes de tentar de novo, para não repetir a falha a cada visita.
            Cache::put(self::CHAVE, $avaliacoes, now()->addMinutes(10));
        }

        return $avaliacoes;
    }

    private function buscar(array $config): array
    {
        $token = Http::asForm()->timeout(5)->post('https://oauth2.googleapis.com/token', [
            'grant_type' => 'refresh_token',
            'client_id' => $config['client_id'],
            'client_secret' => $config['client_secret'],
            'refresh_token' => $config['refresh_token'],
        ])->throw()->json('access_token');

        $fichas = array_values(array_filter(array_map('trim', explode(',', (string) $config['location_id']))));
        $avaliacoes = [];

        foreach ($fichas as $ficha) {
            $url = "https://mybusiness.googleapis.com/v4/accounts/{$config['account_id']}/locations/{$ficha}/reviews";

            $avaliacoes = array_merge($avaliacoes, Http::withToken($token)->timeout(5)
                ->get($url, ['pageSize' => 50, 'orderBy' => 'updateTime desc']) // 50 é o máximo por busca
                ->throw()
                ->json('reviews', []));
        }

        $cincoEstrelas = array_values(array_filter($avaliacoes, fn (array $avaliacao) => ($avaliacao['starRating'] ?? '') === 'FIVE'));

        // Com mais de uma ficha, a ordem do Google se perde: reordena pela data, da mais nova para a mais antiga.
        usort($cincoEstrelas, fn (array $a, array $b) => strcmp($b['createTime'] ?? '', $a['createTime'] ?? ''));

        return array_map(fn (array $avaliacao) => [
            'autor' => $avaliacao['reviewer']['displayName'] ?? null,
            'foto' => $avaliacao['reviewer']['profilePhotoUrl'] ?? null,
            'nota' => 5,
            'texto' => $avaliacao['comment'] ?? null,
            'data' => $avaliacao['createTime'] ?? null,
        ], $cincoEstrelas);
    }
}
