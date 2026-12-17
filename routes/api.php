<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoriaBlogController;
use App\Http\Controllers\CategoriaGaleriaController;
use App\Http\Controllers\EmpresaController;
use App\Http\Controllers\FotoGaleriaController;
use App\Http\Controllers\IntegracaoController;
use App\Http\Controllers\PerguntaController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\ResumoController;
use App\Http\Controllers\ServicoController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\TextoSiteController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    Route::middleware('throttle:publico')->group(function () {
        Route::get('/empresa', [SiteController::class, 'empresa']);
        Route::get('/servicos', [SiteController::class, 'servicos']);
        Route::get('/galeria', [SiteController::class, 'galeria']);
        Route::get('/perguntas', [SiteController::class, 'perguntas']);
        Route::get('/textos', [SiteController::class, 'textos']);
        Route::get('/posts', [SiteController::class, 'posts']);
        Route::get('/posts/{slug}', [SiteController::class, 'post']);
        Route::get('/avaliacoes-google', [IntegracaoController::class, 'avaliacoes']);
        Route::get('/instagram', [IntegracaoController::class, 'instagram']);
    });

    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:login');

    Route::middleware(['auth:sanctum', 'admin', 'throttle:painel'])->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        Route::prefix('admin')->group(function () {
            Route::get('/resumo', ResumoController::class);
            Route::get('/integracoes', [IntegracaoController::class, 'show']);
            Route::put('/integracoes', [IntegracaoController::class, 'update']);
            Route::get('/empresa', [EmpresaController::class, 'show']);
            Route::put('/empresa', [EmpresaController::class, 'update']);
            Route::get('/textos', [TextoSiteController::class, 'show']);
            Route::put('/textos', [TextoSiteController::class, 'update']);

            Route::apiResource('servicos', ServicoController::class)
                ->parameters(['servicos' => 'servico']);
            Route::apiResource('categorias-galeria', CategoriaGaleriaController::class)
                ->parameters(['categorias-galeria' => 'categoria']);
            Route::apiResource('fotos-galeria', FotoGaleriaController::class)
                ->parameters(['fotos-galeria' => 'foto']);
            Route::apiResource('perguntas', PerguntaController::class)
                ->parameters(['perguntas' => 'pergunta']);
            Route::post('/posts/imagens', [PostController::class, 'imagem']);
            Route::apiResource('posts', PostController::class)
                ->parameters(['posts' => 'post']);
            Route::apiResource('categorias-blog', CategoriaBlogController::class)
                ->parameters(['categorias-blog' => 'categoria']);
            Route::apiResource('usuarios', UsuarioController::class)
                ->parameters(['usuarios' => 'usuario']);
        });
    });
});
