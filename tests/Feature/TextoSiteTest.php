<?php

namespace Tests\Feature;

use App\Models\TextoSite;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TextoSiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
    }

    private function envio(array $trocas = []): array
    {
        $atual = $this->getJson('/api/v1/textos')->json('data');

        return [...collect($atual)->reject(fn ($valor, $campo) => str_ends_with($campo, '_url'))->all(), ...$trocas];
    }

    public function test_site_le_os_textos_sem_login(): void
    {
        $this->getJson('/api/v1/textos')
            ->assertOk()
            ->assertJsonPath('data.sobre_titulo', 'Sobre a Clínica Aurora Estética')
            ->assertJsonCount(8, 'data.o_que_fazemos')
            ->assertJsonCount(4, 'data.passos');
    }

    public function test_textos_do_painel_exigem_login(): void
    {
        $this->getJson('/api/v1/admin/textos')->assertUnauthorized();
        $this->putJson('/api/v1/admin/textos', [])->assertUnauthorized();
    }

    public function test_admin_muda_textos_e_listas_e_o_site_ja_ve(): void
    {
        $envio = $this->envio([
            'hero_titulo' => 'Título novo',
            'o_que_fazemos' => [['titulo' => 'Só um', 'texto' => 'Descrição.', 'extra' => 'ignorado']],
        ]);
        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/api/v1/admin/textos', $envio)->assertOk();

        $this->getJson('/api/v1/textos')
            ->assertJsonPath('data.hero_titulo', 'Título novo')
            ->assertJsonPath('data.o_que_fazemos', [['titulo' => 'Só um', 'texto' => 'Descrição.']]);
    }

    public function test_admin_troca_a_foto_e_a_antiga_e_apagada(): void
    {
        $envio = $this->envio(['hero_foto' => UploadedFile::fake()->image('nova.jpg', 1200, 800), '_method' => 'PUT']);
        $antiga = TextoSite::query()->value('hero_foto');
        Sanctum::actingAs(User::factory()->create());

        $this->post('/api/v1/admin/textos', $envio, ['Accept' => 'application/json'])->assertOk();

        $nova = TextoSite::query()->value('hero_foto');
        $this->assertNotSame($antiga, $nova);
        Storage::disk('public')->assertExists($nova);
        Storage::disk('public')->assertMissing($antiga);
    }

    public function test_html_dos_textos_e_limpo_e_titulo_fica_sem_paragrafo(): void
    {
        $envio = $this->envio([
            'sobre_h1' => '<p>Arte <em>e cuidado</em></p><script>alert(1)</script>',
            'quem_somos' => '<p onclick="x()">Texto <strong>forte</strong></p><iframe src="https://exemplo.com"></iframe>',
        ]);
        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/api/v1/admin/textos', $envio)->assertOk();

        $this->getJson('/api/v1/textos')
            ->assertJsonPath('data.sobre_h1', 'Arte <em>e cuidado</em>')
            ->assertJsonPath('data.quem_somos', '<p>Texto <strong>forte</strong></p>');
    }

    public function test_admin_envia_as_fotos_que_eram_fixas_no_site(): void
    {
        $envio = $this->envio([
            'venha_foto' => UploadedFile::fake()->image('venha.jpg', 800, 600),
            'instagram_foto_3' => UploadedFile::fake()->image('ig.jpg', 800, 1000),
            '_method' => 'PUT',
        ]);
        Sanctum::actingAs(User::factory()->create());

        $this->post('/api/v1/admin/textos', $envio, ['Accept' => 'application/json'])->assertOk();

        $dados = $this->getJson('/api/v1/textos')->json('data');
        $this->assertNotNull($dados['venha_foto_url']);
        $this->assertNotNull($dados['instagram_foto_3_url']);
        $this->assertNull($dados['sobre_foto_url']);
    }

    public function test_passo_a_passo_aceita_no_maximo_quatro(): void
    {
        $envio = $this->envio(['passos' => array_fill(0, 5, ['titulo' => 'Passo', 'texto' => 'Texto.'])]);
        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/api/v1/admin/textos', $envio)->assertJsonValidationErrors('passos');
    }
}
