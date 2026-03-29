<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Índices para áreas
        Schema::table('areas', function (Blueprint $table) {
            if (!$this->hasIndex('areas', 'areas_nombre_index')) {
                $table->index('nombre');
            }
            if (!$this->hasIndex('areas', 'areas_activo_index')) {
                $table->index('activo');
            }
        });

        // Índices para cargos
        Schema::table('cargos', function (Blueprint $table) {
            if (!$this->hasIndex('cargos', 'cargos_nombre_index')) {
                $table->index('nombre');
            }
            if (!$this->hasIndex('cargos', 'cargos_activo_index')) {
                $table->index('activo');
            }
        });

        // Índices para turnos
        Schema::table('turnos', function (Blueprint $table) {
            if (!$this->hasIndex('turnos', 'turnos_nombre_index')) {
                $table->index('nombre');
            }
            if (!$this->hasIndex('turnos', 'turnos_activo_index')) {
                $table->index('activo');
            }
        });

        // Índices para empleados
        Schema::table('empleados', function (Blueprint $table) {
            if (!$this->hasIndex('empleados', 'empleados_situacion_contractual_index')) {
                $table->index('situacion_contractual');
            }
            if (!$this->hasIndex('empleados', 'empleados_apellidos_index')) {
                $table->index('apellidos');
            }
            if (!$this->hasIndex('empleados', 'empleados_dni_index')) {
                $table->index('dni');
            }
        });
    }

    public function down(): void
    {
        Schema::table('areas', function (Blueprint $table) {
            $table->dropIndex(['nombre']);
            $table->dropIndex(['activo']);
        });

        Schema::table('cargos', function (Blueprint $table) {
            $table->dropIndex(['nombre']);
            $table->dropIndex(['activo']);
        });

        Schema::table('turnos', function (Blueprint $table) {
            $table->dropIndex(['nombre']);
            $table->dropIndex(['activo']);
        });

        Schema::table('empleados', function (Blueprint $table) {
            $table->dropIndex(['situacion_contractual']);
            $table->dropIndex(['apellidos']);
            $table->dropIndex(['dni']);
        });
    }

    private function hasIndex($table, $indexName): bool
    {
        $conn = Schema::getConnection();
        $dbName = $conn->getDatabaseName();
        
        $query = "SELECT COUNT(*) as count FROM information_schema.statistics 
                  WHERE table_schema = ? AND table_name = ? AND index_name = ?";
        
        $result = $conn->selectOne($query, [$dbName, $table, $indexName]);
        
        return $result->count > 0;
    }
};
