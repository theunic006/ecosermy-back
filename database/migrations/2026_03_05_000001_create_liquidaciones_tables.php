<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('liquidaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empleado_id')->constrained('empleados')->cascadeOnDelete();
            $table->date('fecha_cese');
            $table->date('fecha_ingreso');
            $table->enum('motivo_cese', ['RENUNCIA', 'DESPIDO', 'MUTUO_ACUERDO', 'FIN_CONTRATO', 'JUBILACION'])->default('RENUNCIA');
            $table->string('tipo_contrato', 50)->nullable(); // INDEFINIDO, PLAZO_FIJO, etc.

            // Remuneración computable
            $table->decimal('remuneracion_basica', 10, 2)->default(0);
            $table->decimal('asignacion_familiar', 10, 2)->default(0);
            $table->decimal('bono_regular', 10, 2)->default(0);
            $table->decimal('remuneracion_computable', 10, 2)->default(0);

            // CTS
            $table->integer('cts_meses')->default(0);
            $table->integer('cts_dias')->default(0);
            $table->decimal('cts_trunca', 10, 2)->default(0);

            // Vacaciones
            $table->integer('vacaciones_dias_pendientes')->default(0);
            $table->decimal('vacaciones_no_gozadas', 10, 2)->default(0);
            $table->integer('vacaciones_truncas_meses')->default(0);
            $table->decimal('vacaciones_truncas', 10, 2)->default(0);

            // Gratificación trunca
            $table->string('gratificacion_semestre', 20)->nullable(); // ENE-JUN o JUL-DIC
            $table->integer('gratificacion_meses')->default(0);
            $table->decimal('gratificacion_trunca', 10, 2)->default(0);
            $table->decimal('bonif_extraordinaria', 10, 2)->default(0);

            // Indemnización
            $table->boolean('aplica_indemnizacion')->default(false);
            $table->decimal('indemnizacion', 10, 2)->default(0);

            // Totales
            $table->decimal('total_ingresos', 10, 2)->default(0);
            $table->decimal('adelantos_pendientes', 10, 2)->default(0);
            $table->decimal('otros_descuentos', 10, 2)->default(0);
            $table->decimal('total_descuentos', 10, 2)->default(0);
            $table->decimal('total_neto', 10, 2)->default(0);

            // Estado y control
            $table->enum('estado', ['BORRADOR', 'APROBADO', 'PAGADO'])->default('BORRADOR');
            $table->foreignId('creado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('aprobado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('fecha_aprobacion')->nullable();
            $table->text('observaciones')->nullable();

            $table->timestamps();
        });

        Schema::create('liquidacion_detalles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('liquidacion_id')->constrained('liquidaciones')->cascadeOnDelete();
            $table->string('concepto', 150);
            $table->enum('tipo', ['INGRESO', 'DESCUENTO']);
            $table->decimal('monto', 10, 2)->default(0);
            $table->date('periodo_desde')->nullable();
            $table->date('periodo_hasta')->nullable();
            $table->decimal('dias', 8, 2)->nullable();
            $table->decimal('base_calculo', 10, 2)->nullable();
            $table->text('formula_aplicada')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('liquidacion_detalles');
        Schema::dropIfExists('liquidaciones');
    }
};
