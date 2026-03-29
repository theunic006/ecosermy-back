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
            // Verificar y eliminar columnas de grupos que ya no se usan
            $columnasEliminar = ['total_grupo1', 'total_grupo2', 'total_grupo3', 'total_grupo4', 'dias_redondeados'];
            foreach ($columnasEliminar as $columna) {
                if (Schema::hasColumn('empleado_extras', $columna)) {
                    $table->dropColumn($columna);
                }
            }
        });
        
        Schema::table('empleado_extras', function (Blueprint $table) {
            // Agregar nuevas columnas simplificadas solo si no existen
            if (!Schema::hasColumn('empleado_extras', 'dias')) {
                $table->integer('dias')->default(0)->after('lf')->comment('Total días registrados (suma de todos los tipos)');
            }
            if (!Schema::hasColumn('empleado_extras', 'd_extra')) {
                $table->decimal('d_extra', 6, 2)->default(0)->after('dias')->comment('Días Extra: (LT*1.5) + (TF*2)');
            }
            if (!Schema::hasColumn('empleado_extras', 'd_reducidos')) {
                $table->decimal('d_reducidos', 6, 2)->default(0)->after('d_extra')->comment('Días Reducidos: (F*1.5) + (SU*1.5)');
            }
            
            // Modificar total_dias existente para actualizar comentario
            if (Schema::hasColumn('empleado_extras', 'total_dias')) {
                $table->decimal('total_dias', 6, 2)->default(0)->comment('Total: DIAS + D_EXTRA - D_REDUCIDOS')->change();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('empleado_extras', function (Blueprint $table) {
            // Eliminar nuevas columnas
            $table->dropColumn(['dias', 'd_extra', 'd_reducidos']);
        });
        
        Schema::table('empleado_extras', function (Blueprint $table) {
            // Restaurar columnas eliminadas
            $table->decimal('total_grupo1', 6, 2)->default(0);
            $table->decimal('total_grupo2', 6, 2)->default(0);
            $table->decimal('total_grupo3', 6, 2)->default(0);
            $table->decimal('total_grupo4', 6, 2)->default(0);
            $table->decimal('dias_redondeados', 6, 2)->default(0);
        });
    }
};
