<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vacaciones_cobro', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empleado_id')->constrained('empleados')->cascadeOnDelete();
            $table->foreignId('periodo_id')->constrained('periodos')->cascadeOnDelete();
            $table->integer('anio_periodo')->comment('Año laboral que se cobra: 2022, 2023, etc.');
            $table->date('fecha_inicio')->nullable()->comment('Inicio del rango de cobro');
            $table->date('fecha_fin')->nullable()->comment('Fin del rango de cobro');
            $table->date('fecha_cobro')->nullable()->comment('Fecha en que se realiza el cobro');
            $table->timestamps();

            $table->unique(['empleado_id', 'periodo_id', 'anio_periodo'], 'vac_cobro_emp_per_anio_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vacaciones_cobro');
    }
};
