<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('liquidaciones', function (Blueprint $table) {
            $table->boolean('incluir_vacaciones_pendientes')->default(true)->after('vacaciones_neto');
            $table->integer('vacaciones_dias_disponibles')->default(0)->after('incluir_vacaciones_pendientes');
            $table->json('vacaciones_periodos_pendientes')->nullable()->after('vacaciones_dias_disponibles');
        });
    }

    public function down(): void
    {
        Schema::table('liquidaciones', function (Blueprint $table) {
            $table->dropColumn(['incluir_vacaciones_pendientes', 'vacaciones_dias_disponibles', 'vacaciones_periodos_pendientes']);
        });
    }
};
