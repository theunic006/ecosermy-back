<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Conceptos remunerativos y de descuento
        Schema::create('conceptos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 10)->unique();
            $table->string('nombre');
            $table->string('descripcion')->nullable();
            $table->enum('tipo', ['INGRESO', 'DESCUENTO', 'APORTE_EMPLEADOR']);
            $table->boolean('es_remunerativo')->default(true);
            $table->boolean('afecto_renta')->default(true);
            $table->boolean('afecto_essalud')->default(true);
            $table->boolean('afecto_pensiones')->default(true);
            $table->boolean('es_fijo')->default(false); // Si se aplica automáticamente
            $table->decimal('monto_fijo', 10, 2)->nullable(); // Si tiene monto fijo
            $table->decimal('porcentaje', 6, 4)->nullable(); // Si se calcula por porcentaje
            $table->integer('orden')->default(0); // Orden en la boleta
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conceptos');
    }
};
