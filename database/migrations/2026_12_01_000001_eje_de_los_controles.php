<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * D-060: el control declara qué eje del riesgo mitiga (impacto, probabilidad o
 * ambos). Los controles existentes quedan sin eje (null), que cuenta como
 * «ambos» y la revisión inicial lo marca como advertencia (`sin_eje`).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('controles', function (Blueprint $table) {
            $table->string('eje', 20)->nullable()->after('descripcion');
        });
    }

    public function down(): void
    {
        Schema::table('controles', function (Blueprint $table) {
            $table->dropColumn('eje');
        });
    }
};
