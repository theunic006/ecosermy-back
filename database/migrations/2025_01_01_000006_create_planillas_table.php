<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cabecera de planilla
        Schema::create('planillas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periodo_id')->constrained('periodos');
            $table->integer('mes');
            $table->integer('anio');
            $table->enum('estado', ['BORRADOR', 'CALCULADO', 'APROBADO', 'PAGADO'])->default('BORRADOR');
            $table->decimal('total_ingresos', 12, 2)->default(0);
            $table->decimal('total_descuentos', 12, 2)->default(0);
            $table->decimal('total_aportes', 12, 2)->default(0);
            $table->decimal('total_neto', 12, 2)->default(0);
            $table->integer('total_trabajadores')->default(0);
            $table->foreignId('calculado_por')->nullable()->constrained('users');
            $table->foreignId('aprobado_por')->nullable()->constrained('users');
            $table->timestamp('fecha_calculo')->nullable();
            $table->timestamp('fecha_aprobacion')->nullable();
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->unique(['mes', 'anio']);
        });

        // Detalle de planilla por empleado
        Schema::create('planilla_detalles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('planilla_id')->constrained('planillas')->onDelete('cascade');
            $table->foreignId('empleado_id')->constrained('empleados');

            // Datos del empleado al momento del cálculo
            $table->string('cargo_nombre');
            $table->string('area_nombre');
            $table->decimal('sueldo_base', 10, 2);
            $table->string('sistema_pensiones', 5);

            // Resumen de asistencia
            $table->decimal('dias_trabajados', 5, 1)->default(0);
            $table->decimal('d_extra', 5, 1)->default(0);
            $table->decimal('dias_no_trab', 5, 1)->default(0);
            $table->decimal('d_reducidos', 5, 1)->default(0);
            $table->integer('dias_libres')->default(0);
            $table->integer('libres_trabajados')->default(0);
            $table->integer('faltas')->default(0);
            $table->integer('permisos')->default(0);
            $table->integer('suspensiones')->default(0);
            $table->integer('descansos_medicos')->default(0);
            $table->integer('vacaciones')->default(0);
            $table->integer('accidentes')->default(0);
            $table->integer('parada_planta')->default(0);
            $table->decimal('total_horas', 8, 2)->default(0);

            // Ingresos
            $table->decimal('remuneracion_basica', 10, 2)->default(0);
            $table->decimal('asignacion_familiar', 10, 2)->default(0);
            $table->decimal('bonos', 10, 2)->default(0);
            $table->decimal('bono_regular', 10, 2)->default(0);
            $table->decimal('viaticos', 10, 2)->default(0);
            $table->decimal('alimentacion', 10, 2)->default(0);
            $table->decimal('adelanto_recibido', 10, 2)->default(0);
            $table->decimal('monto_libres_trabajados', 10, 2)->default(0);
            $table->decimal('monto_vacaciones', 10, 2)->default(0);
            $table->decimal('subsidios', 10, 2)->default(0);
            $table->decimal('otros_ingresos', 10, 2)->default(0);
            $table->decimal('total_ingresos', 10, 2)->default(0);

            // Remuneración computable
            $table->decimal('remuneracion_computable', 10, 2)->default(0);

            // Descuentos
            $table->decimal('descuento_onp', 10, 2)->default(0);
            $table->decimal('descuento_afp_aporte', 10, 2)->default(0);
            $table->decimal('descuento_afp_comision', 10, 2)->default(0);
            $table->decimal('descuento_afp_seguro', 10, 2)->default(0);
            $table->decimal('descuento_afp_total', 10, 2)->default(0);
            $table->decimal('descuento_faltas', 10, 2)->default(0);
            $table->decimal('descuento_permisos', 10, 2)->default(0);
            $table->decimal('descuento_suspensiones', 10, 2)->default(0);
            $table->decimal('adelantos', 10, 2)->default(0);
            $table->decimal('prestamos', 10, 2)->default(0);
            $table->decimal('judicial', 10, 2)->default(0);
            $table->decimal('otros_descuentos', 10, 2)->default(0);
            $table->decimal('total_descuentos', 10, 2)->default(0);

            // Neto
            $table->decimal('neto_pagar', 10, 2)->default(0);

            // Aportes del empleador
            $table->decimal('essalud', 10, 2)->default(0);
            $table->decimal('sctr_salud', 10, 2)->default(0);
            $table->decimal('sctr_pension', 10, 2)->default(0);
            $table->decimal('total_aportes', 10, 2)->default(0);

            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->unique(['planilla_id', 'empleado_id']);
        });

        // Detalle de conceptos aplicados por empleado
        Schema::create('planilla_detalle_conceptos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('planilla_detalle_id')->constrained('planilla_detalles')->onDelete('cascade');
            $table->foreignId('concepto_id')->constrained('conceptos');
            $table->enum('tipo', ['INGRESO', 'DESCUENTO', 'APORTE_EMPLEADOR']);
            $table->decimal('monto', 10, 2)->default(0);
            $table->string('descripcion')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('planilla_detalle_conceptos');
        Schema::dropIfExists('planilla_detalles');
        Schema::dropIfExists('planillas');
    }
};
