<?php

namespace App\Http\Controllers;

use App\Models\CategoriaGaleria;
use App\Models\FotoGaleria;
use App\Models\Pergunta;
use App\Models\Post;
use App\Models\Servico;
use App\Models\User;
use Illuminate\Http\JsonResponse;

/** Números do painel inicial. */
class ResumoController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json(['data' => [
            'servicos' => Servico::count(),
            'categorias' => CategoriaGaleria::count(),
            'fotos' => FotoGaleria::count(),
            'perguntas' => Pergunta::count(),
            'posts' => Post::count(),
            'usuarios' => User::count(),
        ]]);
    }
}
