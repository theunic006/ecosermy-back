<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('historial_laboral_previo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empleado_id')->constrained('empleados')->cascadeOnDelete();

            // Datos de la empresa anterior
            $table->string('empresa', 200);
            $table->string('ruc', 20)->nullable();
            $table->string('cargo', 150)->nullable();
            $table->string('area', 150)->nullable();

            // Periodo trabajado
            $table->date('fecha_inicio');
            $table->date('fecha_fin');

            // Tiempo calculado (se puede recalcular pero se guarda para performance)
            $table->integer('anios')->default(0);
            $table->integer('meses')->default(0);
            $table->integer('dias')->default(0);

            // Remuneración
            $table->decimal('ultimo_sueldo_bruto', 10, 2)->default(0);
            $table->string('moneda', 3)->default('PEN'); // PEN, USD

            // Motivo de cese
            $table->string('motivo_cese', 200)->nullable();

            // Beneficios pendientes al salir (informativo)
            $table->decimal('cts_pendiente', 10, 2)->default(0);
            $table->integer('vacaciones_pendientes_dias')->default(0);

            // Si la antigüedad de este empleo se reconoce para el cálculo de beneficios actual
            $table->boolean('reconocer_antiguedad')->default(false);

            $table->text('observaciones')->nullable();
            $table->foreignId('registrado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['empleado_id', 'fecha_inicio']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historial_laboral_previo');
    }
};
