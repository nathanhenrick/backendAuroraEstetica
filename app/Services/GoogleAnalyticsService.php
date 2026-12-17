<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Números do Google Analytics (Data API) mostrados no painel. Mesma implementação do site da Climatiza.
 *
 * São duas coisas separadas:
 *   - CONTAR as visitas: só precisa do ID "G-XXXXXXXXXX", colado no painel em Integrações. Não é credencial.
 *   - MOSTRAR os números no painel (este arquivo): FALTA, no servidor:
 *       1. Ativar a "Google Analytics Data API" no Google Cloud e criar uma conta de serviço.
 *       2. Salvar o JSON da chave em storage/app/private/google-analytics.json (fora do Git).
 *       3. Adicionar o e-mail da conta de serviço como Leitor na propriedade do Analytics.
 *       4. Preencher GOOGLE_ANALYTICS_PROPERTY_ID no .env (número da propriedade, não o G-).
 *
 * O resultado é guardado por 15 minutos para não gastar a cota da API.
 */
class GoogleAnalyticsService
{
    private const CHAVE = 'google-analytics-resumo';

    public const PERIODOS = [7, 30, 90];

    /** Eventos de lead enviados pelo site (plugins/analytics.client.ts) e o nome mostrado no painel. */
    private const LEADS = [
        'lead_whatsapp' => 'WhatsApp',
        'lead_telefone' => 'Telefone',
    ];

    /** Grupos de canais padrão do Google Analytics, que a API só devolve em inglês. */
    private const ORIGENS = [
        'Direct' => 'Direto',
        'Organic Search' => 'Busca orgânica',
        'Paid Search' => 'Busca paga',
        'Organic Social' => 'Redes sociais (orgânico)',
        'Paid Social' => 'Redes sociais (pago)',
        'Organic Video' => 'Vídeo (orgânico)',
        'Paid Video' => 'Vídeo (pago)',
        'Organic Shopping' => 'Shopping (orgânico)',
        'Paid Shopping' => 'Shopping (pago)',
        'Paid Other' => 'Outros anúncios',
        'Referral' => 'Links de outros sites',
        'Email' => 'E-mail',
        'Display' => 'Anúncios gráficos',
        'Cross-network' => 'Várias redes (anúncios)',
        'Affiliates' => 'Afiliados',
        'Audio' => 'Áudio',
        'SMS' => 'SMS',
        'Mobile Push Notifications' => 'Notificações no celular',
        'AI Assistant' => 'Assistentes de IA',
        'Unassigned' => 'Não classificado',
        '(other)' => 'Outros',
    ];

    /** @return array{status: string, dados?: array} status: ok | nao_configurado | erro */
    public function resumo(int $dias = 30): array
    {
        $config = config('services.google_analytics');
        $arquivo = $config['credentials'] ?? null;

        if (empty($config['property_id']) || ! $arquivo || ! is_file($arquivo)) {
            return ['status' => 'nao_configurado'];
        }

        $dias = in_array($dias, self::PERIODOS, true) ? $dias : 30;
        $chave = self::CHAVE.'-'.$dias;

        $guardado = Cache::get($chave);
        if ($guardado !== null) {
            return $guardado;
        }

        try {
            $resultado = ['status' => 'ok', 'dados' => $this->buscar($config['property_id'], $arquivo, $dias)];
            Cache::put($chave, $resultado, now()->addMinutes(15));
        } catch (Throwable $erro) {
            // Só a classe e o código: a mensagem da resposta pode trazer dados da credencial.
            Log::warning('Falha ao buscar dados no Google Analytics', ['erro' => $erro::class, 'codigo' => $erro->getCode()]);
            $resultado = ['status' => 'erro'];
            Cache::put($chave, $resultado, now()->addMinutes(2));
        }

        return $resultado;
    }

    private function buscar(string $propriedade, string $arquivo, int $dias): array
    {
        $token = $this->token($arquivo);
        $periodo = [['startDate' => ($dias - 1).'daysAgo', 'endDate' => 'today']];

        $resposta = Http::withToken($token)->timeout(10)
            ->post("https://analyticsdata.googleapis.com/v1beta/properties/{$propriedade}:batchRunReports", [
                'requests' => [
                    [
                        'dateRanges' => $periodo,
                        'metrics' => [['name' => 'activeUsers'], ['name' => 'sessions'], ['name' => 'screenPageViews']],
                    ],
                    [
                        'dateRanges' => $periodo,
                        'dimensions' => [['name' => 'pagePath']],
                        'metrics' => [['name' => 'screenPageViews']],
                        'orderBys' => [['metric' => ['metricName' => 'screenPageViews'], 'desc' => true]],
                        'limit' => 10,
                    ],
                    [
                        'dateRanges' => $periodo,
                        'dimensions' => [['name' => 'sessionDefaultChannelGroup']],
                        'metrics' => [['name' => 'sessions']],
                        'orderBys' => [['metric' => ['metricName' => 'sessions'], 'desc' => true]],
                        'limit' => 10,
                    ],
                    [
                        'dateRanges' => $periodo,
                        'dimensions' => [['name' => 'date']],
                        'metrics' => [['name' => 'activeUsers'], ['name' => 'sessions']],
                        'orderBys' => [['dimension' => ['dimensionName' => 'date']]],
                    ],
                    [
                        'dateRanges' => $periodo,
                        'dimensions' => [['name' => 'eventName']],
                        'metrics' => [['name' => 'eventCount']],
                        'dimensionFilter' => ['filter' => [
                            'fieldName' => 'eventName',
                            'inListFilter' => ['values' => array_keys(self::LEADS)],
                        ]],
                    ],
                ],
            ])->throw()->json('reports', []);

        // Em chamada separada: o batchRunReports aceita no máximo 5 relatórios.
        $cidades = Http::withToken($token)->timeout(10)
            ->post("https://analyticsdata.googleapis.com/v1beta/properties/{$propriedade}:runReport", [
                'dateRanges' => $periodo,
                'dimensions' => [['name' => 'city']],
                'metrics' => [['name' => 'activeUsers']],
                'orderBys' => [['metric' => ['metricName' => 'activeUsers'], 'desc' => true]],
                'limit' => 10,
            ])->throw()->json('rows', []);

        $totais = $resposta[0]['rows'][0]['metricValues'] ?? [];
        $linhas = fn (int $indice) => array_map(
            fn (array $linha) => ['nome' => $linha['dimensionValues'][0]['value'] ?? '', 'total' => (int) ($linha['metricValues'][0]['value'] ?? 0)],
            $resposta[$indice]['rows'] ?? []
        );

        $porEvento = [];
        foreach ($resposta[4]['rows'] ?? [] as $linha) {
            $porEvento[$linha['dimensionValues'][0]['value'] ?? ''] = (int) ($linha['metricValues'][0]['value'] ?? 0);
        }
        $leads = [];
        foreach (self::LEADS as $evento => $nome) {
            $leads[] = ['nome' => $nome, 'total' => $porEvento[$evento] ?? 0];
        }

        // O Google só devolve os dias com movimento: completa os demais com zero.
        $porDia = [];
        foreach ($resposta[3]['rows'] ?? [] as $linha) {
            $porDia[$linha['dimensionValues'][0]['value'] ?? ''] = [
                (int) ($linha['metricValues'][0]['value'] ?? 0),
                (int) ($linha['metricValues'][1]['value'] ?? 0),
            ];
        }
        $diario = [];
        for ($i = $dias - 1; $i >= 0; $i--) {
            $dia = now()->subDays($i);
            [$usuarios, $sessoes] = $porDia[$dia->format('Ymd')] ?? [0, 0];
            $diario[] = ['data' => $dia->format('Y-m-d'), 'usuarios' => $usuarios, 'sessoes' => $sessoes];
        }

        return [
            'periodo_dias' => $dias,
            'usuarios' => (int) ($totais[0]['value'] ?? 0),
            'sessoes' => (int) ($totais[1]['value'] ?? 0),
            'visualizacoes' => (int) ($totais[2]['value'] ?? 0),
            'leads' => $leads,
            'total_leads' => array_sum(array_column($leads, 'total')),
            'diario' => $diario,
            'paginas' => $linhas(1),
            'origens' => array_map(
                fn (array $linha) => ['nome' => self::ORIGENS[$linha['nome']] ?? $linha['nome'], 'total' => $linha['total']],
                $linhas(2)
            ),
            'cidades' => array_map(function (array $linha) {
                $nome = $linha['dimensionValues'][0]['value'] ?? '';

                return [
                    'nome' => in_array($nome, ['', '(not set)'], true) ? 'Não identificada' : $nome,
                    'total' => (int) ($linha['metricValues'][0]['value'] ?? 0),
                ];
            }, $cidades),
        ];
    }

    /** Troca a chave da conta de serviço (JWT assinado) por um token de acesso de curta duração. */
    private function token(string $arquivo): string
    {
        $credenciais = json_decode((string) file_get_contents($arquivo), true);
        if (empty($credenciais['client_email']) || empty($credenciais['private_key'])) {
            throw new RuntimeException('Arquivo de credenciais inválido');
        }

        $base64 = fn (string $texto) => rtrim(strtr(base64_encode($texto), '+/', '-_'), '=');
        $agora = time();
        $conteudo = $base64(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])).'.'.$base64(json_encode([
            'iss' => $credenciais['client_email'],
            'scope' => 'https://www.googleapis.com/auth/analytics.readonly',
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => $agora,
            'exp' => $agora + 3600,
        ]));

        if (! openssl_sign($conteudo, $assinatura, $credenciais['private_key'], OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Falha ao assinar o token');
        }

        return Http::asForm()->timeout(10)->post('https://oauth2.googleapis.com/token', [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $conteudo.'.'.$base64($assinatura),
        ])->throw()->json('access_token');
    }
}
