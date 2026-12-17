<?php

namespace Tests\Feature;

use App\Models\CategoriaGaleria;
use App\Models\FotoGaleria;
use App\Models\Servico;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PainelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);

        $categoria = CategoriaGaleria::create(['nome' => 'Clínica', 'slug' => 'clinica']);
        FotoGaleria::create(['categoria_id' => $categoria->id, 'arquivo' => 'galeria/x.webp', 'alt' => 'Teste', 'ativo' => true]);
    }

    public static function rotasProtegidas(): array
    {
        $rotas = [
            ['GET', 'auth/me'], ['POST', 'auth/logout'], ['GET', 'admin/resumo'],
            ['GET', 'admin/empresa'], ['PUT', 'admin/empresa'],
        ];

        foreach (['servicos', 'categorias-galeria', 'fotos-galeria', 'perguntas', 'usuarios'] as $recurso) {
            array_push(
                $rotas,
                ['GET', "admin/{$recurso}"], ['POST', "admin/{$recurso}"], ['GET', "admin/{$recurso}/1"],
                ['PUT', "admin/{$recurso}/1"], ['DELETE', "admin/{$recurso}/1"],
            );
        }

        return $rotas;
    }

    #[DataProvider('rotasProtegidas')]
    public function test_rota_do_painel_exige_login(string $metodo, string $rota): void
    {
        $this->json($metodo, "/api/v1/{$rota}")->assertUnauthorized();
    }

    public function test_login_entrega_token_e_recusa_senha_errada(): void
    {
        $usuario = User::factory()->create(['password' => 'Segredo12345']);

        $this->postJson('/api/v1/auth/login', ['email' => $usuario->email, 'senha' => 'errada'])
            ->assertUnauthorized();

        $token = $this->postJson('/api/v1/auth/login', ['email' => $usuario->email, 'senha' => 'Segredo12345'])
            ->assertOk()
            ->json('data.token');

        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', $usuario->email);
    }

    public function test_login_limita_as_tentativas(): void
    {
        foreach (range(1, 5) as $tentativa) {
            $this->postJson('/api/v1/auth/login', ['email' => 'x@y.com', 'senha' => 'errada'])->assertUnauthorized();
        }

        $this->postJson('/api/v1/auth/login', ['email' => 'x@y.com', 'senha' => 'errada'])->assertTooManyRequests();
    }

    public function test_login_limita_a_conta_mesmo_trocando_de_ip(): void
    {
        foreach (range(1, 20) as $n) {
            $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.{$n}"])
                ->postJson('/api/v1/auth/login', ['email' => 'x@y.com', 'senha' => 'errada'])
                ->assertUnauthorized();
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.1'])
            ->postJson('/api/v1/auth/login', ['email' => 'x@y.com', 'senha' => 'errada'])
            ->assertTooManyRequests();
    }

    public function test_cria_edita_e_apaga_servico_com_foto(): void
    {
        $this->entrar();

        $dados = [
            'titulo' => 'Corrimão',
            'descricao' => 'Corrimão de vidro.',
            'mensagem_whatsapp' => 'Oi!',
            'ativo' => true,
            'destaque_home' => false,
        ];

        $id = $this->postJson('/api/v1/admin/servicos', [...$dados, 'foto' => UploadedFile::fake()->image('a.jpg', 2400, 1200)])
            ->assertCreated()
            ->assertJsonPath('data.slug', 'corrimao')
            ->json('data.id');

        $foto = Servico::findOrFail($id)->foto;
        Storage::disk('public')->assertExists($foto);
        $this->assertSame(1600, getimagesizefromstring(Storage::disk('public')->get($foto))[0]);

        $this->putJson("/api/v1/admin/servicos/{$id}", [...$dados, 'titulo' => 'Corrimão novo'])
            ->assertOk()
            ->assertJsonPath('data.titulo', 'Corrimão novo');

        $this->deleteJson("/api/v1/admin/servicos/{$id}")->assertOk();
        Storage::disk('public')->assertMissing($foto);
    }

    public function test_foto_da_galeria_exige_imagem_valida(): void
    {
        $this->entrar();

        $this->postJson('/api/v1/admin/fotos-galeria', [
            'categoria_id' => CategoriaGaleria::query()->value('id'),
            'alt' => 'Teste',
            'ativo' => true,
            'destaque_home' => false,
            'foto' => UploadedFile::fake()->create('virus.php', 10),
        ])->assertUnprocessable()->assertJsonValidationErrors('foto');
    }

    public function test_imagem_acima_de_5000_pixels_e_recusada(): void
    {
        $this->entrar();

        foreach ([[5001, 10], [10, 5001]] as [$largura, $altura]) {
            $this->postJson('/api/v1/admin/posts/imagens', ['foto' => UploadedFile::fake()->image('a.png', $largura, $altura)])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('foto');
        }

        $this->postJson('/api/v1/admin/posts/imagens', ['foto' => UploadedFile::fake()->image('a.png', 5000, 10)])
            ->assertCreated();
    }

    public function test_edita_foto_sem_reenviar_a_imagem(): void
    {
        $this->entrar();
        $foto = FotoGaleria::query()->firstOrFail();

        $this->putJson("/api/v1/admin/fotos-galeria/{$foto->id}", [
            'categoria_id' => $foto->categoria_id,
            'alt' => 'Novo texto',
            'ativo' => false,
            'destaque_home' => false,
        ])->assertOk()->assertJsonPath('data.alt', 'Novo texto');

        $this->assertSame($foto->arquivo, $foto->fresh()->arquivo);
    }

    public function test_categoria_com_fotos_nao_pode_ser_apagada(): void
    {
        $this->entrar();

        $this->deleteJson('/api/v1/admin/categorias-galeria/'.CategoriaGaleria::query()->value('id'))
            ->assertUnprocessable();
    }

    public function test_gerencia_perguntas_categorias_e_empresa(): void
    {
        $this->entrar();

        $this->postJson('/api/v1/admin/perguntas', [
            'pergunta' => 'Nova?', 'resposta' => 'Sim.', 'ativo' => true, 'destaque_home' => false,
        ])->assertCreated();

        $this->postJson('/api/v1/admin/categorias-galeria', ['nome' => 'Fachadas'])
            ->assertCreated()
            ->assertJsonPath('data.slug', 'fachadas');

        $empresa = $this->getJson('/api/v1/admin/empresa')->json('data');

        $this->putJson('/api/v1/admin/empresa', [
            ...$empresa,
            'telefone' => '(44) 3000-0000', 'whatsapp' => '(44) 3000-0000',
            'endereco' => 'Rua de teste', 'numero' => '1', 'cep' => '00000-000',
            'horario_atendimento' => 'Horário de teste',
        ])->assertOk();
        $this->getJson('/api/v1/empresa')->assertJsonPath('data.telefone', '(44) 3000-0000');
    }

    public function test_empresa_salva_parcial_so_com_o_nome_obrigatorio(): void
    {
        $this->entrar();

        $vazios = array_fill_keys(
            ['telefone', 'whatsapp', 'endereco', 'numero', 'bairro', 'cidade', 'estado', 'cep', 'horario_atendimento'],
            '',
        );
        $empresa = [...$this->getJson('/api/v1/admin/empresa')->json('data'), ...$vazios];

        $this->putJson('/api/v1/admin/empresa', $empresa)->assertOk();
        $this->assertDatabaseHas('empresas', $vazios);

        // O painel manda null nos campos em branco.
        $this->putJson('/api/v1/admin/empresa', [...$empresa, ...array_fill_keys(array_keys($vazios), null)])->assertOk();
        $this->assertDatabaseHas('empresas', $vazios);

        $this->putJson('/api/v1/admin/empresa', [...$empresa, 'nome' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('nome');
    }

    public function test_usuario_nao_apaga_a_si_mesmo_e_senha_fraca_e_recusada(): void
    {
        $eu = $this->entrar();

        $this->deleteJson("/api/v1/admin/usuarios/{$eu->id}")->assertUnprocessable();

        $this->postJson('/api/v1/admin/usuarios', ['name' => 'Ana', 'email' => 'ana@exemplo.com', 'password' => '123'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->postJson('/api/v1/admin/usuarios', ['name' => 'Ana', 'email' => 'ana@exemplo.com', 'password' => 'Segredo12345'])
            ->assertCreated()
            ->assertJsonMissingPath('data.password');
    }

    public function test_logout_invalida_so_o_token_usado(): void
    {
        $usuario = User::factory()->create();
        $este = $usuario->createToken('painel')->plainTextToken;
        $outro = $usuario->createToken('painel')->plainTextToken;

        $this->withToken($este)->postJson('/api/v1/auth/logout')->assertOk();

        $this->app['auth']->forgetGuards();
        $this->withToken($este)->getJson('/api/v1/auth/me')->assertUnauthorized();
        $this->app['auth']->forgetGuards();
        $this->withToken($outro)->getJson('/api/v1/auth/me')->assertOk();
    }

    public function test_token_do_login_para_de_valer_quando_expira(): void
    {
        config(['clinica.token_horas' => 1]);
        $usuario = User::factory()->create(['password' => 'Segredo12345']);
        $token = $this->postJson('/api/v1/auth/login', ['email' => $usuario->email, 'senha' => 'Segredo12345'])
            ->json('data.token');

        $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk();

        $this->travel(61)->minutes();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_trocar_a_propria_senha_derruba_as_outras_sessoes(): void
    {
        $usuario = User::factory()->create();
        $atual = $usuario->createToken('painel');
        $usuario->createToken('painel');
        $alheio = User::factory()->create()->createToken('painel');
        $dados = ['name' => $usuario->name, 'email' => $usuario->email];

        $this->withToken($atual->plainTextToken)
            ->putJson("/api/v1/admin/usuarios/{$usuario->id}", $dados)->assertOk();
        $this->assertSame(2, $usuario->tokens()->count());

        $this->withToken($atual->plainTextToken)
            ->putJson("/api/v1/admin/usuarios/{$usuario->id}", [...$dados, 'password' => 'OutraSenha123'])->assertOk();

        $this->assertSame([$atual->accessToken->id], $usuario->tokens()->pluck('id')->all());
        $this->assertModelExists($alheio->accessToken);
    }

    private function entrar(): User
    {
        return Sanctum::actingAs(User::factory()->create());
    }
}
