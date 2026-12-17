<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('textos_site', function (Blueprint $table) {
            $table->string('procedimentos_scroll', 20)->default('alternado');
        });
    }

    public function down(): void
    {
        Schema::table('textos_site', function (Blueprint $table) {
            $table->dropColumn('procedimentos_scroll');
        });
    }
};
