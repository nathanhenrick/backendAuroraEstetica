<?php

namespace App\Traits;

use Illuminate\Support\Facades\Cache;

/** Qualquer alteração no painel aparece no site na hora. */
trait LimpaCachePublico
{
    public static function bootLimpaCachePublico(): void
    {
        $limpar = static function (): void {
            foreach (['empresa', 'servicos', 'galeria', 'perguntas', 'textos', 'posts'] as $chave) {
                Cache::forget("publico:{$chave}");
            }
        };

        static::saved($limpar);
        static::deleted($limpar);
    }
}
