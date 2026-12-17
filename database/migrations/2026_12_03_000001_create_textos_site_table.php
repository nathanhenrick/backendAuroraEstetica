<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('textos_site', function (Blueprint $table) {
            $table->id();
            $table->string('hero_titulo', 120);
            $table->string('hero_texto', 300);
            $table->string('hero_foto')->nullable();
            $table->string('sobre_titulo', 120);
            $table->string('sobre_descricao');
            $table->text('quem_somos');
            $table->string('quem_somos_foto')->nullable();
            $table->string('quem_somos_foto_alt');
            $table->json('o_que_fazemos');
            $table->json('passos');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('textos_site');
    }
};
