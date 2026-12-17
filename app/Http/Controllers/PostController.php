<?php

namespace App\Http\Controllers;

use App\Http\Requests\PostRequest;
use App\Http\Resources\PostResource;
use App\Models\Post;
use App\Services\ImagemService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PostController extends Controller
{
    public function __construct(private readonly ImagemService $imagens) {}

    public function index(): AnonymousResourceCollection
    {
        return PostResource::collection(Post::query()->with('categoria')->recente()->get());
    }

    public function show(Post $post): PostResource
    {
        return new PostResource($post->load('categoria'));
    }

    public function store(PostRequest $request): JsonResponse
    {
        $dados = $this->dados($request);
        $dados['slug'] = $this->slugLivre($dados['titulo']);

        return (new PostResource(Post::create($dados)))->response()->setStatusCode(201);
    }

    /** O slug não muda na edição: o endereço já pode ter sido compartilhado. */
    public function update(PostRequest $request, Post $post): PostResource
    {
        $antiga = $post->foto;
        $post->update($this->dados($request));

        if ($request->hasFile('foto')) {
            $this->imagens->apagar($antiga);
        }

        return new PostResource($post);
    }

    public function destroy(Post $post): JsonResponse
    {
        $post->delete();
        $this->imagens->apagar($post->foto);

        return response()->json(['message' => 'Post removido.']);
    }

    /**
     * Imagem colocada no meio do texto pelo editor.
     * ponytail: imagem tirada do texto fica no disco; limpar por comando se um dia pesar.
     */
    public function imagem(Request $request): JsonResponse
    {
        $request->validate([
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192', 'dimensions:max_width=5000,max_height=5000'],
        ]);

        $caminho = $this->imagens->salvar($request->file('foto'), 'blog');

        return response()->json(['data' => ['url' => Storage::disk('public')->url($caminho)]], 201);
    }

    private function dados(PostRequest $request): array
    {
        $dados = Arr::except($request->validated(), 'foto');

        if ($request->hasFile('foto')) {
            $dados['foto'] = $this->imagens->salvar($request->file('foto'), 'blog');
        }

        return $dados;
    }

    private function slugLivre(string $titulo): string
    {
        $base = Str::slug($titulo) ?: 'post';
        $slug = $base;

        for ($n = 2; Post::query()->where('slug', $slug)->exists(); $n++) {
            $slug = "{$base}-{$n}";
        }

        return $slug;
    }
}
