<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Obtener todos los empleados
        $empleados = DB::table('empleados')->get();
        
        $unidades = ['OFICINA CENTRAL', 'VOLCAN', 'ALPAYANA', 'CHINALCO'];
        
        foreach ($empleados as $empleado) {
            // Asignar una unidad aleatoria de las 4 opciones
            $unidadAleatoria = $unidades[array_rand($unidades)];
            
            DB::table('empleados')
                ->where('id', $empleado->id)
                ->update(['unidad' => $unidadAleatoria]);
        }
    }

    public function down(): void
    {
        // No hay rollback necesario ya que son datos ficticios
    }
};
