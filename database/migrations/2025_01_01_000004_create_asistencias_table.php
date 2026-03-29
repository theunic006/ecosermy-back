<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asistencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empleado_id')->constrained('empleados')->onDelete('cascade');
            $table->foreignId('periodo_id')->constrained('periodos');
            $table->date('fecha');
            $table->integer('dia'); // 1-31

            // Tipo de registro
            $table->string('tipo_registro', 10);
            // Valores posibles:
            // Jornadas: '8', '9.14', '9.58', '9.59', '10.28', 'N' (noche)
            // Incidencias: 'DL','LT','DM','F','P','SU','AC','V','LP','PP'

            $table->decimal('horas_trabajadas', 5, 2)->default(0);
            $table->text('observacion')->nullable();
            $table->foreignId('registrado_por')->nullable()->constrained('users');
            $table->timestamps();

            $table->unique(['empleado_id', 'fecha']);
            $table->index(['periodo_id', 'empleado_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asistencias');
    }
};
