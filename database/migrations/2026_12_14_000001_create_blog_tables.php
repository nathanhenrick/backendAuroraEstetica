<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categorias_blog', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('slug')->unique();
            $table->unsignedInteger('ordem')->default(0);
            $table->timestamps();
        });

        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('categoria_id')->constrained('categorias_blog')->restrictOnDelete();
            $table->string('titulo');
            $table->string('slug')->unique();
            $table->string('resumo');
            $table->longText('conteudo');
            $table->string('foto');
            $table->string('foto_alt')->nullable();
            $table->date('publicado_em');
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
        Schema::dropIfExists('categorias_blog');
    }
};
