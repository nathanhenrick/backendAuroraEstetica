<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// O token do Instagram vence em 60 dias; renovar toda semana deixa folga. Precisa do cron do Laravel no servidor.
Artisan::command('instagram:renovar', function (App\Services\InstagramService $instagram) {
    $this->info($instagram->renovar() ? 'Token renovado.' : 'Nada renovado (sem token ou o Instagram recusou).');
})->purpose('Renova o token de acesso do Instagram');

Illuminate\Support\Facades\Schedule::command('instagram:renovar')->weekly();
