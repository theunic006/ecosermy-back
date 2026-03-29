<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('planilla_detalles', function (Blueprint $table) {
            $table->integer('dias_vac_cobradas')->default(0)->after('monto_vacaciones');
            $table->decimal('monto_vac_cobradas', 10, 2)->default(0)->after('dias_vac_cobradas');
        });
    }

    public function down(): void
    {
        Schema::table('planilla_detalles', function (Blueprint $table) {
            $table->dropColumn(['dias_vac_cobradas', 'monto_vac_cobradas']);
        });
    }
};
