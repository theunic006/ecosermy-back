<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('liquidaciones', function (Blueprint $table) {
            // Tiempo total de servicios (años, meses, días exactos entre ingreso y cese)
            $table->integer('tiempo_servicio_anos')->default(0)->after('fecha_ingreso');
            $table->integer('tiempo_servicio_meses')->default(0)->after('tiempo_servicio_anos');
            $table->integer('tiempo_servicio_dias')->default(0)->after('tiempo_servicio_meses');

            // Días sueltos en vacaciones truncas (después de los meses completos)
            $table->integer('vacaciones_truncas_dias')->default(0)->after('vacaciones_truncas_meses');

            // Días en el mes parcial de gratificación trunca (informativo)
            $table->integer('gratificacion_dias')->default(0)->after('gratificacion_meses');
        });
    }

    public function down(): void
    {
        Schema::table('liquidaciones', function (Blueprint $table) {
            $table->dropColumn([
                'tiempo_servicio_anos',
                'tiempo_servicio_meses',
                'tiempo_servicio_dias',
                'vacaciones_truncas_dias',
                'gratificacion_dias',
            ]);
        });
    }
};
