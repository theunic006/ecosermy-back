<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('liquidaciones', function (Blueprint $table) {
            // Promedio de gratificación percibida (1/6) — campo manual, suma a remComputable
            $table->decimal('prom_gratificacion', 10, 2)->default(0)->after('bono_regular');

            // Base vacacional = solo Sueldo Básico + Asig. Familiar (sin prom. grat.)
            $table->decimal('vacaciones_base', 10, 2)->default(0)->after('vacaciones_truncas');

            // Descuento AFP/ONP aplicado sobre vacaciones truncas
            $table->decimal('vacaciones_descuento_pension', 10, 2)->default(0)->after('vacaciones_base');

            // Vacaciones truncas neto (bruto - descuento pensión)
            $table->decimal('vacaciones_neto', 10, 2)->default(0)->after('vacaciones_descuento_pension');
        });
    }

    public function down(): void
    {
        Schema::table('liquidaciones', function (Blueprint $table) {
            $table->dropColumn([
                'prom_gratificacion',
                'vacaciones_base',
                'vacaciones_descuento_pension',
                'vacaciones_neto',
            ]);
        });
    }
};
