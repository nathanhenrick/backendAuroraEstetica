<?php

namespace Tests\Feature;

use App\Models\CategoriaBlog;
use App\Models\Post;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BlogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setTime(12, 0)); // mesma data no UTC e no Brasil
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
        CategoriaBlog::create(['nome' => 'Cuidados', 'slug' => 'cuidados', 'ordem' => 1]);
    }

    public static function rotasProtegidas(): array
    {
        $rotas = [['POST', 'admin/posts/imagens']];

        foreach (['posts', 'categorias-blog'] as $recurso) {
            array_push(
                $rotas,
                ['GET', "admin/{$recurso}"], ['POST', "admin/{$recurso}"], ['GET', "admin/{$recurso}/1"],
                ['PUT', "admin/{$recurso}/1"], ['DELETE', "admin/{$recurso}/1"],
            );
        }

        return $rotas;
    }

    #[DataProvider('rotasProtegidas')]
    public function test_rota_do_blog_no_painel_exige_login(string $metodo, string $rota): void
    {
        $this->json($metodo, "/api/v1/{$rota}")->assertUnauthorized();
    }

    public function test_lista_publica_traz_so_os_publicados_sem_o_conteudo(): void
    {
        $this->post_('Antigo', ['publicado_em' => today()->subWeek()]);
        $this->post_('Novo', ['publicado_em' => today()]);
        $this->post_('Rascunho', ['ativo' => false]);
        $this->post_('Agendado', ['publicado_em' => today()->addDay()]);

        $this->getJson('/api/v1/posts')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.titulo', 'Novo')
            ->assertJsonPath('data.1.titulo', 'Antigo')
            ->assertJsonStructure(['data' => [['slug', 'resumo', 'foto_url', 'publicado_em', 'categoria' => ['nome', 'slug']]]])
            ->assertJsonMissingPath('data.0.conteudo');
    }

    public function test_post_publico_traz_o_conteudo_e_esconde_rascunho(): void
    {
        $this->post_('Box', ['conteudo' => '<p>Texto</p>']);
        $this->post_('Rascunho', ['ativo' => false]);

        $this->getJson('/api/v1/posts/box')->assertOk()->assertJsonPath('data.conteudo', '<p>Texto</p>');
        $this->getJson('/api/v1/posts/rascunho')->assertNotFound();
        $this->getJson('/api/v1/posts/nao-existe')->assertNotFound();
    }

    public function test_cria_edita_e_apaga_post_limpando_o_html(): void
    {
        $this->entrar();
        $this->getJson('/api/v1/posts')->assertJsonCount(0, 'data'); // deixa o cache cheio

        $dados = [
            'categoria_id' => CategoriaBlog::query()->value('id'),
            'titulo' => 'Box de vidro',
            'resumo' => 'Como escolher.',
            'conteudo' => '<h2>Vidro</h2><p onclick="x()">Oi&nbsp;tudo <a href="javascript:alert(1)">link</a> <a href="/servicos">serviços</a></p><script>alert(1)</script><img src="data:image/png;base64,AAAA">',
            'publicado_em' => today()->toDateString(),
            'ativo' => true,
        ];

        $resposta = $this->postJson('/api/v1/admin/posts', [...$dados, 'foto' => UploadedFile::fake()->image('a.jpg', 800, 600)])
            ->assertCreated()
            ->assertJsonPath('data.slug', 'box-de-vidro');

        $html = $resposta->json('data.conteudo');
        foreach (['onclick', 'javascript:', '<script', 'data:image', "\u{A0}", '&nbsp;'] as $proibido) {
            $this->assertStringNotContainsString($proibido, $html);
        }
        $this->assertStringContainsString('<h2>Vidro</h2>', $html);
        $this->assertStringContainsString('href="/servicos"', $html);

        $this->getJson('/api/v1/posts')->assertJsonCount(1, 'data');

        $id = $resposta->json('data.id');
        $capa = Post::findOrFail($id)->foto;

        // O endereço não muda quando o título muda.
        $this->putJson("/api/v1/admin/posts/{$id}", [...$dados, 'titulo' => 'Outro título'])
            ->assertOk()
            ->assertJsonPath('data.slug', 'box-de-vidro');

        $this->deleteJson("/api/v1/admin/posts/{$id}")->assertOk();
        Storage::disk('public')->assertMissing($capa);
    }

    public function test_post_exige_capa_e_conteudo_de_verdade(): void
    {
        $this->entrar();

        $this->postJson('/api/v1/admin/posts', [
            'categoria_id' => CategoriaBlog::query()->value('id'),
            'titulo' => 'Vazio', 'resumo' => 'x', 'conteudo' => '<p><br></p>',
            'publicado_em' => today()->toDateString(), 'ativo' => true,
        ])->assertUnprocessable()->assertJsonValidationErrors(['conteudo', 'foto']);
    }

    public function test_imagem_do_editor_vira_arquivo(): void
    {
        $this->entrar();

        $url = $this->postJson('/api/v1/admin/posts/imagens', ['foto' => UploadedFile::fake()->image('a.png', 400, 300)])
            ->assertCreated()
            ->json('data.url');

        Storage::disk('public')->assertExists('blog/'.basename($url));

        $this->postJson('/api/v1/admin/posts/imagens', ['foto' => UploadedFile::fake()->create('a.php', 1)])
            ->assertUnprocessable();
    }

    public function test_categoria_com_posts_nao_pode_ser_apagada(): void
    {
        $this->entrar();
        $post = $this->post_('Box');

        $this->deleteJson("/api/v1/admin/categorias-blog/{$post->categoria_id}")->assertUnprocessable();

        $id = $this->postJson('/api/v1/admin/categorias-blog', ['nome' => 'Novidades'])
            ->assertCreated()
            ->assertJsonPath('data.slug', 'novidades')
            ->json('data.id');

        $this->deleteJson("/api/v1/admin/categorias-blog/{$id}")->assertOk();
    }

    private function post_(string $titulo, array $extra = []): Post
    {
        return Post::create([
            'categoria_id' => CategoriaBlog::query()->value('id'),
            'titulo' => $titulo,
            'slug' => str($titulo)->slug(),
            'resumo' => 'Resumo',
            'conteudo' => '<p>Oi</p>',
            'foto' => 'blog/x.webp',
            'publicado_em' => today(),
            'ativo' => true,
            ...$extra,
        ]);
    }

    private function entrar(): User
    {
        return Sanctum::actingAs(User::factory()->create());
    }
}
