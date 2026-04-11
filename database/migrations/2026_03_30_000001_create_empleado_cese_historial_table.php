<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('empleado_cese_historial', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empleado_id')->constrained('empleados')->cascadeOnDelete();
            $table->enum('accion', ['CESE', 'REACTIVACION']);
            $table->date('fecha_cese')->nullable();
            $table->string('motivo_cese', 255)->nullable();
            $table->date('fecha_reactivacion')->nullable();
            $table->string('motivo_reactivacion', 255)->nullable();
            $table->string('situacion_anterior', 20)->nullable()->comment('Situación contractual antes de la acción');
            $table->string('situacion_nueva', 20)->nullable()->comment('Situación contractual después de la acción');
            $table->foreignId('registrado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['empleado_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('empleado_cese_historial');
    }
};
