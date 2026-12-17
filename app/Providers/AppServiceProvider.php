<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // O painel chega à API pelo servidor do Nuxt, que repassa o IP do visitante.
        // Lido da config (e não do env) para continuar valendo depois do `config:cache`.
        if ($proxies = config('clinica.proxies')) {
            TrustProxies::at(array_map('trim', explode(',', $proxies)));
        }

        // O site renderiza no servidor, então muitas visitas chegam do mesmo IP.
        RateLimiter::for('publico', fn (Request $request) => Limit::perMinute(600)->by($request->ip()));

        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by(Str::lower((string) $request->input('email')).'|'.$request->ip()),
            Limit::perMinute(30)->by($request->ip()),
            // Mesmo trocando de IP, ninguém testa senhas sem parar numa conta.
            Limit::perMinute(20)->by('conta|'.Str::lower((string) $request->input('email'))),
        ]);

        RateLimiter::for('painel', fn (Request $request) => Limit::perMinute(240)->by((string) $request->user()?->id));
    }
}
