<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categorias_galeria', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('slug')->unique();
            $table->unsignedInteger('ordem')->default(0);
            $table->timestamps();
        });

        Schema::create('fotos_galeria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('categoria_id')->constrained('categorias_galeria')->restrictOnDelete();
            $table->string('arquivo');
            $table->string('alt');
            $table->string('legenda')->nullable();
            $table->unsignedInteger('ordem')->default(0);
            $table->boolean('ativo')->default(true);
            $table->boolean('destaque_home')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fotos_galeria');
        Schema::dropIfExists('categorias_galeria');
    }
};
