<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class IntegracoesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        Http::preventStrayRequests();
    }

    public function test_sem_credenciais_nada_sai_nem_e_buscado(): void
    {
        config(['services.google_perfil' => [], 'services.instagram.token' => null]);

        $this->getJson('/api/v1/avaliacoes-google')->assertOk()->assertExactJson(['data' => []]);
        $this->getJson('/api/v1/instagram')->assertOk()->assertExactJson(['data' => []]);
    }

    public function test_so_avaliacoes_de_cinco_estrelas_saem(): void
    {
        config(['services.google_perfil' => ['client_id' => 'a', 'client_secret' => 'b', 'refresh_token' => 'c', 'account_id' => '1', 'location_id' => '2']]);
        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 't']),
            'mybusiness.googleapis.com/*' => Http::response(['reviews' => [
                ['starRating' => 'FIVE', 'comment' => 'Ótimo', 'reviewer' => ['displayName' => 'Ana'], 'createTime' => '2026-01-01'],
                ['starRating' => 'THREE', 'comment' => 'Ok', 'reviewer' => ['displayName' => 'Bia']],
            ]]),
        ]);

        $this->getJson('/api/v1/avaliacoes-google')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.texto', 'Ótimo');
    }

    public function test_instagram_devolve_imagem_e_link_e_video_usa_a_capa(): void
    {
        config(['services.instagram.token' => 'x']);
        Http::fake(['graph.instagram.com/*' => Http::response(['data' => [
            ['media_type' => 'IMAGE', 'media_url' => 'https://cdn/a.jpg', 'permalink' => 'https://ig/a'],
            ['media_type' => 'VIDEO', 'media_url' => 'https://cdn/b.mp4', 'thumbnail_url' => 'https://cdn/b.jpg', 'permalink' => 'https://ig/b'],
        ]])]);

        $this->getJson('/api/v1/instagram')->assertOk()->assertExactJson(['data' => [
            ['imagem' => 'https://cdn/a.jpg', 'link' => 'https://ig/a'],
            ['imagem' => 'https://cdn/b.jpg', 'link' => 'https://ig/b'],
        ]]);
    }

    public function test_painel_salva_o_id_do_analytics_e_o_site_ve(): void
    {
        $this->putJson('/api/v1/admin/integracoes', ['google_analytics_id' => 'G-AB12'])->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create());
        $this->putJson('/api/v1/admin/integracoes', ['google_analytics_id' => 'qualquer coisa'])->assertUnprocessable();
        $this->putJson('/api/v1/admin/integracoes', ['google_analytics_id' => 'g-ab12cd'])->assertOk();

        $this->getJson('/api/v1/empresa')->assertOk()->assertJsonPath('data.google_analytics_id', 'G-AB12CD');
    }
}
