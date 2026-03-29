<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('planilla_detalles', function (Blueprint $table) {
            // Columnas de asistencia faltantes
            $table->decimal('d_extra', 5, 1)->default(0)->after('dias_trabajados');
            $table->decimal('dias_no_trab', 5, 1)->default(0)->after('d_extra');
            $table->decimal('d_reducidos', 5, 1)->default(0)->after('dias_no_trab');

            // Ingresos faltantes
            $table->decimal('bono_regular', 10, 2)->default(0)->after('bonos');
            $table->decimal('viaticos', 10, 2)->default(0)->after('bono_regular');
            $table->decimal('alimentacion', 10, 2)->default(0)->after('viaticos');
            $table->decimal('adelanto_recibido', 10, 2)->default(0)->after('alimentacion');
        });
    }

    public function down(): void
    {
        Schema::table('planilla_detalles', function (Blueprint $table) {
            $table->dropColumn([
                'd_extra', 'dias_no_trab', 'd_reducidos',
                'bono_regular', 'viaticos', 'alimentacion', 'adelanto_recibido',
            ]);
        });
    }
};
