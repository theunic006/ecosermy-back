<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('actividad_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('user_nombre')->nullable();

            // Clasificación
            $table->enum('tipo', ['usuario', 'sistema'])->default('usuario')->index();
            $table->enum('nivel', ['info', 'warning', 'error'])->default('info');

            // Qué hizo
            $table->string('modulo', 80)->index();          // empleados, tareo, vacaciones, planilla, etc.
            $table->string('accion', 40)->index();           // crear, editar, eliminar, login, error, etc.
            $table->string('descripcion', 500);              // texto legible: "Editó empleado Juan Pérez"

            // Datos de auditoría (JSON)
            $table->json('datos_antes')->nullable();
            $table->json('datos_despues')->nullable();
            $table->unsignedBigInteger('registro_id')->nullable(); // id del registro afectado
            $table->string('registro_tipo', 120)->nullable();      // App\Models\Empleado

            // Request info
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->string('url', 500)->nullable();
            $table->string('metodo', 10)->nullable();

            $table->timestamps();

            // Índices compuestos para búsquedas rápidas
            $table->index(['tipo', 'created_at']);
            $table->index(['modulo', 'accion']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('actividad_logs');
    }
};
