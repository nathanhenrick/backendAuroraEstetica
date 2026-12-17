<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('empresas', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('telefone', 30);
            $table->string('whatsapp', 30);
            $table->string('instagram')->nullable();
            $table->string('email')->nullable();
            $table->string('endereco');
            $table->string('numero', 20);
            $table->string('bairro');
            $table->string('cidade');
            $table->string('estado', 2);
            $table->string('cep', 9);
            $table->string('horario_atendimento');
            $table->string('maps_url', 500)->nullable();
            $table->json('produtos_orcamento')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('empresas');
    }
};
