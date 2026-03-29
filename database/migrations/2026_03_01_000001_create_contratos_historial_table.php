<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contratos_historial', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empleado_id')->constrained('empleados')->cascadeOnDelete();
            $table->integer('contrato_numero')->default(1); // Número de contrato (1ro, 2do, 3ro...)
            $table->date('fecha_inicio');
            $table->date('fecha_fin')->nullable();
            $table->date('fecha_cese')->nullable();
            $table->string('tipo_contrato', 50)->nullable(); // PLAZO_FIJO, INDEFINIDO, PARCIAL
            $table->string('cargo', 150)->nullable(); // Cargo durante ese contrato
            $table->string('area', 150)->nullable(); // Área durante ese contrato
            $table->decimal('sueldo', 10, 2)->nullable(); // Sueldo durante ese contrato
            $table->string('situacion', 20)->default('VIGENTE'); // VIGENTE, CESADO
            $table->string('motivo_cese', 255)->nullable();
            $table->text('observaciones')->nullable();
            $table->unsignedBigInteger('registrado_por')->nullable();
            $table->timestamps();

            $table->index(['empleado_id', 'contrato_numero']);
            $table->index('situacion');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contratos_historial');
    }
};
