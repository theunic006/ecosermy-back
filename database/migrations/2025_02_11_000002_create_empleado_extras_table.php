<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('empleado_extras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empleado_id')->constrained('empleados')->onDelete('cascade');
            $table->foreignId('periodo_id')->constrained('periodos')->onDelete('cascade');
            $table->decimal('bono', 8, 2)->default(0)->comment('Bono mensual total');
            $table->decimal('viaticos', 8, 2)->default(0)->comment('Viáticos mensuales totales');
            $table->decimal('alimentacion', 8, 2)->default(0)->comment('Alimentación mensual total');
            $table->timestamps();

            // Un solo registro por empleado por periodo
            $table->unique(['empleado_id', 'periodo_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('empleado_extras');
    }
};
