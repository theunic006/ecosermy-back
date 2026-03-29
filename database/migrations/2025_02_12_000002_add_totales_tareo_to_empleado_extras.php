<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('empleado_extras', function (Blueprint $table) {
            // Contadores por tipo de registro
            $table->integer('td')->default(0)->after('dias_redondeados')->comment('Trabajo de Día');
            $table->integer('tn')->default(0)->after('td')->comment('Trabajo de Noche');
            $table->integer('dl')->default(0)->after('tn')->comment('Día Libre');
            $table->integer('lt')->default(0)->after('dl')->comment('Libre Trabajado');
            $table->integer('dm')->default(0)->after('lt')->comment('Descanso Médico');
            $table->integer('f')->default(0)->after('dm')->comment('Falta');
            $table->integer('p')->default(0)->after('f')->comment('Permiso');
            $table->integer('su')->default(0)->after('p')->comment('Suspensión');
            $table->integer('v')->default(0)->after('su')->comment('Vacaciones');
            $table->integer('lp')->default(0)->after('v')->comment('Licencia Paternidad');
            $table->integer('lm')->default(0)->after('lp')->comment('Licencia Maternidad');
            $table->integer('r')->default(0)->after('lm')->comment('Retirado');
            $table->integer('tf')->default(0)->after('r')->comment('Trabajo Feriado');
            $table->integer('tfd')->default(0)->after('tf')->comment('Trabajo Feriado Día Libre');
            $table->integer('lf')->default(0)->after('tfd')->comment('Licencia Fallecimiento');
            
            // Totales agrupados
            $table->decimal('total_positivos', 6, 2)->default(0)->after('lf')->comment('Total días positivos (≥1)');
            $table->decimal('total_neutros', 6, 2)->default(0)->after('total_positivos')->comment('Total días neutros (=0)');
            $table->decimal('total_negativos', 6, 2)->default(0)->after('total_neutros')->comment('Total días negativos (<0)');
            $table->decimal('total_dias', 6, 2)->default(0)->after('total_negativos')->comment('Total general de días');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('empleado_extras', function (Blueprint $table) {
            $table->dropColumn([
                'td', 'tn', 'dl', 'lt', 'dm', 'f', 'p', 'su', 'v', 'lp', 'lm', 'r', 'tf', 'tfd', 'lf',
                'total_positivos', 'total_neutros', 'total_negativos', 'total_dias'
            ]);
        });
    }
};
