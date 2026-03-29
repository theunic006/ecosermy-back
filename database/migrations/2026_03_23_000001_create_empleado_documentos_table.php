<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('empleado_documentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empleado_id')->constrained('empleados')->onDelete('cascade');

            // Tipo de documento: asignacion_familiar, dni, cv, contrato, otros
            $table->string('tipo', 60);

            // Nombre legible para mostrar en la UI (ej: "Acta de nacimiento hijo Juan")
            $table->string('nombre', 200);

            // Ruta relativa dentro del disco 'documentos'
            // Ejemplo: alpayana/12345678/asignacion_familiar_1.pdf
            $table->string('ruta', 500);

            // Nombre original del archivo subido
            $table->string('nombre_original', 200);

            // Tamaño en bytes
            $table->unsignedBigInteger('tamano')->nullable();

            // Usuario que subió el archivo
            $table->foreignId('subido_por')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->index(['empleado_id', 'tipo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('empleado_documentos');
    }
};
