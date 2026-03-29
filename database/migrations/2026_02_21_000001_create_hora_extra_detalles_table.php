<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hora_extra_detalles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empleado_id')->constrained('empleados')->onDelete('cascade');
            $table->foreignId('periodo_id')->constrained('periodos')->onDelete('cascade');
            $table->date('fecha');
            $table->time('hora_inicio')->nullable();
            $table->time('hora_fin')->nullable();
            $table->decimal('total_horas', 8, 2)->default(0);
            $table->timestamps();

            // Un empleado no puede tener dos registros de hora extra el mismo día en el mismo periodo
            $table->unique(['empleado_id', 'periodo_id', 'fecha'], 'hed_emp_per_fecha_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hora_extra_detalles');
    }
};
