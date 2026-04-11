<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('empleado_sueldo_periodo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empleado_id')->constrained('empleados')->onDelete('cascade');
            $table->foreignId('periodo_id')->constrained('periodos')->onDelete('cascade');
            $table->decimal('sueldo_base', 10, 2);
            $table->foreignId('contrato_historial_id')->nullable()->constrained('contratos_historial')->onDelete('set null');
            $table->timestamps();

            // Un empleado solo puede tener un sueldo por periodo
            $table->unique(['empleado_id', 'periodo_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('empleado_sueldo_periodo');
    }
};
