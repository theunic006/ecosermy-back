<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabla de áreas
        Schema::create('areas', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('descripcion')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // Tabla de cargos
        Schema::create('cargos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('descripcion')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // Tabla de turnos
        Schema::create('turnos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre'); // 10x5, 14x7, etc
            $table->integer('dias_trabajo');
            $table->integer('dias_descanso');
            $table->decimal('horas_jornada', 5, 2)->default(8.00);
            $table->string('descripcion')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // Tabla de AFPs
        Schema::create('afps', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->decimal('comision_flujo', 6, 4)->default(0); // % comisión sobre flujo
            $table->decimal('comision_mixta', 6, 4)->default(0); // % comisión mixta
            $table->decimal('prima_seguro', 6, 4)->default(0);   // % prima de seguro
            $table->decimal('aporte_obligatorio', 6, 4)->default(10.00); // 10%
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('afps');
        Schema::dropIfExists('turnos');
        Schema::dropIfExists('cargos');
        Schema::dropIfExists('areas');
    }
};
