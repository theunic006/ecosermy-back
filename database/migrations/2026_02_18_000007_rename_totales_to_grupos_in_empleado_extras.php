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
            // Renombrar y reorganizar para que coincida con los 4 grupos del frontend
            $table->renameColumn('total_positivos', 'total_grupo1');
            $table->renameColumn('total_neutros', 'total_grupo3');
            $table->renameColumn('total_negativos', 'total_grupo4');
        });
        
        Schema::table('empleado_extras', function (Blueprint $table) {
            // Agregar total_grupo2 (ganancia) después de total_grupo1
            $table->decimal('total_grupo2', 6, 2)->default(0)->after('total_grupo1')->comment('Total Grupo 2 (LT, TF) - Ganancia');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('empleado_extras', function (Blueprint $table) {
            $table->dropColumn('total_grupo2');
        });
        
        Schema::table('empleado_extras', function (Blueprint $table) {
            $table->renameColumn('total_grupo1', 'total_positivos');
            $table->renameColumn('total_grupo3', 'total_neutros');
            $table->renameColumn('total_grupo4', 'total_negativos');
        });
    }
};
