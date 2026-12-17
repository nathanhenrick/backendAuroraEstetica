<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Últimas publicações do Instagram da clínica (Instagram API com login do Instagram).
 *
 * FALTA PARA FUNCIONAR:
 *   1. O Instagram da clínica precisa ser conta profissional (Empresa ou Criador de conteúdo).
 *   2. Criar um app em developers.facebook.com com o produto "Instagram" e adicionar a conta da clínica.
 *   3. Gerar o token de acesso de longa duração no painel do app e colar em INSTAGRAM_ACCESS_TOKEN no .env.
 *   4. O token vence em 60 dias. O comando `instagram:renovar` renova sozinho toda semana
 *      (routes/console.php), mas o servidor precisa do cron do Laravel:
 *      * * * * * cd /caminho/da/api && php artisan schedule:run
 *
 * Sem token, devolve lista vazia e o site mostra as fotos do painel (ou as ilustrativas).
 */
class InstagramService
{
    private const CHAVE = 'instagram-feed';

    /** O token renovado fica aqui; o do .env vale até a primeira renovação. */
    private const ARQUIVO = 'instagram-token.txt';

    public function configurado(): bool
    {
        return $this->token() !== '';
    }

    public function listar(): array
    {
        if (! $this->configurado()) {
            return [];
        }

        $guardado = Cache::get(self::CHAVE);
        if ($guardado !== null) {
            return $guardado;
        }

        try {
            $itens = Http::timeout(5)->get('https://graph.instagram.com/me/media', [
                'fields' => 'media_type,media_url,thumbnail_url,permalink',
                'limit' => 12,
                'access_token' => $this->token(),
            ])->throw()->json('data', []);

            $posts = [];
            foreach ($itens as $item) {
                // Vídeo e Reels mostram a capa.
                $imagem = ($item['media_type'] ?? '') === 'VIDEO' ? ($item['thumbnail_url'] ?? null) : ($item['media_url'] ?? null);
                if ($imagem && ! empty($item['permalink'])) {
                    $posts[] = ['imagem' => $imagem, 'link' => $item['permalink']];
                }
            }
            $posts = array_slice($posts, 0, 5);
            // Os endereços das imagens do Instagram vencem: não guardar por dias.
            Cache::put(self::CHAVE, $posts, now()->addHours(3));
        } catch (Throwable $erro) {
            // Só a classe e o código: a mensagem traz a URL, e a URL traz o token.
            Log::warning('Falha ao buscar publicações do Instagram', ['erro' => $erro::class, 'codigo' => $erro->getCode()]);
            $posts = [];
            Cache::put(self::CHAVE, $posts, now()->addMinutes(10));
        }

        return $posts;
    }

    public function renovar(): bool
    {
        if (! $this->configurado()) {
            return false;
        }

        try {
            $novo = Http::timeout(10)->get('https://graph.instagram.com/refresh_access_token', [
                'grant_type' => 'ig_refresh_token',
                'access_token' => $this->token(),
            ])->throw()->json('access_token');
        } catch (Throwable $erro) {
            Log::warning('Falha ao renovar o token do Instagram', ['erro' => $erro::class, 'codigo' => $erro->getCode()]);

            return false;
        }

        if (! $novo) {
            return false;
        }

        Storage::disk('local')->put(self::ARQUIVO, $novo);
        Cache::forget(self::CHAVE);

        return true;
    }

    private function token(): string
    {
        if (! config('services.instagram.token')) {
            return '';
        }

        return trim((string) Storage::disk('local')->get(self::ARQUIVO)) ?: (string) config('services.instagram.token');
    }
}
