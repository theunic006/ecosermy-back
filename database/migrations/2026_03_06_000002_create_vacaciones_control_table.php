<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vacaciones_control', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empleado_id')->constrained('empleados')->cascadeOnDelete();

            // Año laboral (no calendario: va de fecha_ingreso a fecha_ingreso+1año)
            // Ej: si ingresó 15/03/2024, año laboral 1 = 15/03/2024 - 14/03/2025
            $table->integer('anio_laboral'); // 1, 2, 3...
            $table->date('periodo_inicio');
            $table->date('periodo_fin');

            // Sueldo base al momento del corte (para calcular valor del día de vacación)
            $table->decimal('sueldo_base_referencia', 10, 2)->default(0);
            $table->decimal('remuneracion_computable', 10, 2)->default(0);

            // Días de vacaciones
            $table->integer('dias_derecho')->default(30); // Por ley son 30 días por año completo
            $table->integer('dias_gozados')->default(0);  // Días efectivamente tomados
            $table->integer('dias_vendidos')->default(0);  // Días vendidos (máx 15 por ley)
            $table->integer('dias_pendientes')->default(30); // = derecho - gozados - vendidos

            // Montos
            $table->decimal('monto_vendido', 10, 2)->default(0);
            $table->decimal('monto_pagado_vacaciones', 10, 2)->default(0);

            // Fechas de goce (registro)
            $table->date('fecha_inicio_goce')->nullable();
            $table->date('fecha_fin_goce')->nullable();

            // Estado
            $table->enum('estado', ['PENDIENTE', 'PARCIAL', 'GOZADO', 'VENCIDO'])->default('PENDIENTE');
            // PENDIENTE = no ha tomado vacaciones
            // PARCIAL = tomó algunos días
            // GOZADO = tomó todos los 30 días
            // VENCIDO = pasó más de 1 año sin gozar (doble pago)

            $table->boolean('doble_pago')->default(false); // Si venció y le corresponde pago doble
            $table->text('observaciones')->nullable();
            $table->foreignId('registrado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['empleado_id', 'anio_laboral']);
            $table->index(['empleado_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vacaciones_control');
    }
};
