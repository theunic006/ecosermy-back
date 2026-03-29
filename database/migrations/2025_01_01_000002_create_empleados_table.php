<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('empleados', function (Blueprint $table) {
            $table->id();
            $table->string('codigo_trabajador')->unique();
            $table->string('apellidos');
            $table->string('nombres');
            $table->string('dni', 8)->unique();
            $table->date('fecha_nacimiento')->nullable();
            $table->string('direccion')->nullable();
            $table->string('celular', 15)->nullable();

            // Datos laborales
            $table->foreignId('cargo_id')->constrained('cargos');
            $table->foreignId('area_id')->constrained('areas');
            $table->foreignId('turno_id')->nullable()->constrained('turnos');
            $table->decimal('sueldo_base', 10, 2);
            $table->date('fecha_ingreso');
            $table->enum('situacion_contractual', ['VIGENTE', 'CESADO', 'SUSPENDIDO', 'NUEVO'])->default('NUEVO');
            $table->date('contrato_inicio')->nullable();
            $table->date('contrato_fin')->nullable();

            // Datos de beneficios
            $table->boolean('tiene_asignacion_familiar')->default(false);
            $table->enum('sistema_pensiones', ['ONP', 'AFP'])->default('ONP');
            $table->foreignId('afp_id')->nullable()->constrained('afps');
            $table->string('cussp')->nullable();
            $table->boolean('essalud_vida')->default(false);
            $table->string('banco')->nullable();
            $table->string('cuenta_haberes')->nullable();
            $table->string('cci')->nullable(); // Código de cuenta interbancaria

            // Metadatos
            $table->date('fecha_cese')->nullable();
            $table->string('motivo_cese')->nullable();
            $table->text('observaciones')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('empleados');
    }
};
