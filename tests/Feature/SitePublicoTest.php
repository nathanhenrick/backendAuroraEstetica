<?php

namespace Tests\Feature;

use App\Models\CategoriaGaleria;
use App\Models\FotoGaleria;
use App\Models\Pergunta;
use App\Models\Servico;
use App\Services\ImagemService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SitePublicoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
    }

    public function test_empresa_traz_os_dados_da_clinica(): void
    {
        $this->getJson('/api/v1/empresa')
            ->assertOk()
            ->assertJsonPath('data.cidade', 'Umuarama')
            ->assertJsonCount(8, 'data.produtos_orcamento');
    }

    public function test_servicos_traz_apenas_os_ativos_em_ordem(): void
    {
        $this->getJson('/api/v1/servicos')
            ->assertOk()
            ->assertJsonCount(8, 'data')
            ->assertJsonPath('data.0.titulo', 'Harmonização facial');
    }

    public function test_galeria_traz_categorias_com_fotos(): void
    {
        foreach (['Um', 'Dois', 'Três'] as $nome) {
            $categoria = CategoriaGaleria::create(['nome' => $nome, 'slug' => str($nome)->slug()]);
            FotoGaleria::create(['categoria_id' => $categoria->id, 'arquivo' => 'galeria/x.webp', 'alt' => $nome, 'legenda' => $nome, 'ativo' => true]);
        }

        $this->getJson('/api/v1/galeria')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure(['data' => [['nome', 'slug', 'fotos' => [['foto_url', 'alt', 'legenda']]]]]);
    }

    public function test_perguntas_esconde_as_inativas_e_o_cache_se_atualiza(): void
    {
        $this->getJson('/api/v1/perguntas')->assertOk()->assertJsonCount(8, 'data');

        Pergunta::query()->first()->update(['ativo' => false]);

        $this->getJson('/api/v1/perguntas')->assertOk()->assertJsonCount(7, 'data');
    }

    public function test_servico_desativado_some_do_site(): void
    {
        $this->getJson('/api/v1/servicos')->assertJsonCount(8, 'data');

        Servico::query()->where('titulo', 'Harmonização facial')->firstOrFail()->update(['ativo' => false]);

        $this->getJson('/api/v1/servicos')
            ->assertJsonCount(7, 'data')
            ->assertJsonMissing(['titulo' => 'Harmonização facial']);
    }

    public function test_galeria_esconde_foto_inativa_e_categoria_so_com_inativas(): void
    {
        $visivel = CategoriaGaleria::create(['nome' => 'Visível', 'slug' => 'visivel']);
        $oculta = CategoriaGaleria::create(['nome' => 'Oculta', 'slug' => 'oculta']);
        FotoGaleria::create(['categoria_id' => $visivel->id, 'arquivo' => 'galeria/a.webp', 'alt' => 'Ativa', 'ativo' => true]);
        FotoGaleria::create(['categoria_id' => $visivel->id, 'arquivo' => 'galeria/b.webp', 'alt' => 'Inativa', 'ativo' => false]);
        FotoGaleria::create(['categoria_id' => $oculta->id, 'arquivo' => 'galeria/c.webp', 'alt' => 'Inativa', 'ativo' => false]);

        $this->getJson('/api/v1/galeria')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'visivel')
            ->assertJsonCount(1, 'data.0.fotos')
            ->assertJsonPath('data.0.fotos.0.alt', 'Ativa');
    }

    public function test_placeholder_do_seeder_nao_sai_como_foto_no_site(): void
    {
        $this->getJson('/api/v1/servicos')->assertOk()->assertJsonPath('data.0.foto_url', null);
        $this->getJson('/api/v1/textos')
            ->assertOk()
            ->assertJsonPath('data.hero_foto_url', null)
            ->assertJsonPath('data.quem_somos_foto_url', null);

        // Só a resposta muda: o registro continua com a foto, que o painel mostra.
        $this->assertNotNull(Servico::query()->ordenado()->first()->foto);
    }

    public function test_foto_enviada_continua_saindo_no_site(): void
    {
        $caminho = app(ImagemService::class)->salvar(UploadedFile::fake()->image('real.jpg', 40, 30), 'servicos');
        Servico::query()->ordenado()->first()->update(['foto' => $caminho]);

        $this->getJson('/api/v1/servicos')
            ->assertOk()
            ->assertJsonPath('data.0.foto_url', Storage::disk('public')->url($caminho));
    }

    public function test_rotas_publicas_nao_aceitam_escrita(): void
    {
        $this->postJson('/api/v1/perguntas', [])->assertStatus(405);
        $this->putJson('/api/v1/empresa', [])->assertStatus(405);
    }
}
