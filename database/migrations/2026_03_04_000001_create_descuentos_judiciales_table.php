<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('descuentos_judiciales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empleado_id')->constrained('empleados')->onDelete('cascade');
            $table->string('nombre_beneficiario', 100);
            $table->string('apellidos_beneficiario', 100);
            $table->decimal('monto', 10, 2);
            $table->string('expediente', 80)->nullable();
            $table->string('juzgado', 150)->nullable();
            $table->string('concepto', 150)->nullable()->comment('Ej: Alimentos, Embargo, Etc.');
            $table->boolean('activo')->default(true);
            $table->text('observaciones')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('descuentos_judiciales');
    }
};
