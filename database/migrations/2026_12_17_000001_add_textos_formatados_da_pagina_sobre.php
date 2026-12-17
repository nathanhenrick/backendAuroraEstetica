<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Os textos da página Sobre passam a ser editados no Quill e guardados em HTML. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('textos_site', function (Blueprint $table) {
            $table->text('sobre_descricao')->change();
            $table->text('sobre_h1')->nullable();
            $table->text('sobre_historia_titulo')->nullable();
            $table->text('sobre_historia_texto')->nullable();
            $table->text('sobre_atende_titulo')->nullable();
            $table->text('sobre_atende_nome')->nullable();
        });

        $paragrafos = fn (string $texto) => collect(preg_split('/\R+/', trim($texto)))
            ->filter()
            ->map(fn (string $linha) => '<p>'.e($linha).'</p>')
            ->implode('');

        foreach (DB::table('textos_site')->get() as $linha) {
            DB::table('textos_site')->where('id', $linha->id)->update([
                'sobre_descricao' => $paragrafos($linha->sobre_descricao),
                'quem_somos' => $paragrafos($linha->quem_somos),
                'sobre_h1' => 'Naturalidade <em>e Segurança</em>',
                'sobre_historia_titulo' => 'Uma história de <em>mais de 15 anos</em>',
                'sobre_historia_texto' => '<p>A Clínica Arte Estética atende em Umuarama, na Zona IV, com harmonização facial e procedimentos estéticos. São mais de 15 anos de trabalho, com naturalidade e segurança em cada detalhe.</p>',
                'sobre_atende_titulo' => 'Quem <em>atende</em>',
                'sobre_atende_nome' => 'Dra. Artemizia',
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('textos_site', function (Blueprint $table) {
            $table->dropColumn(['sobre_h1', 'sobre_historia_titulo', 'sobre_historia_texto', 'sobre_atende_titulo', 'sobre_atende_nome']);
        });
    }
};
