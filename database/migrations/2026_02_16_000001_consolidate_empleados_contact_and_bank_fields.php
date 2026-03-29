<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Copiar datos de telefono a celular si celular está vacío (solo si telefono existe)
        if (Schema::hasColumn('empleados', 'telefono')) {
            DB::statement('UPDATE empleados SET celular = telefono WHERE celular IS NULL OR celular = ""');
        }

        Schema::table('empleados', function (Blueprint $table) {
            // 2. Agregar columna cci si no existe
            if (!Schema::hasColumn('empleados', 'cci')) {
                $table->string('cci', 50)->nullable()->after('cuenta_bancaria');
            }
        });

        // 3. Eliminar columnas en un bloque separado para evitar conflictos
        Schema::table('empleados', function (Blueprint $table) {
            if (Schema::hasColumn('empleados', 'telefono')) {
                $table->dropColumn('telefono');
            }
        });

        Schema::table('empleados', function (Blueprint $table) {
            if (Schema::hasColumn('empleados', 'cuenta_haberes')) {
                $table->dropColumn('cuenta_haberes');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('empleados', function (Blueprint $table) {
            // Restaurar las columnas eliminadas
            $table->string('telefono', 15)->nullable()->after('celular');
            $table->string('cuenta_haberes')->nullable()->after('banco');
        });
    }
};
