<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Fotos que antes eram fixas no site e passam a poder ser trocadas no painel. */
return new class extends Migration
{
    private const COLUNAS = [
        'atendimento_foto', 'venha_foto', 'sobre_foto',
        'instagram_foto_1', 'instagram_foto_2', 'instagram_foto_3', 'instagram_foto_4', 'instagram_foto_5',
    ];

    public function up(): void
    {
        Schema::table('textos_site', function (Blueprint $table) {
            foreach (self::COLUNAS as $coluna) {
                $table->string($coluna)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('textos_site', fn (Blueprint $table) => $table->dropColumn(self::COLUNAS));
    }
};
