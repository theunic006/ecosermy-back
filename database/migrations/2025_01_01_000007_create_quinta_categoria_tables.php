<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Configuración de UIT por año
        Schema::create('quinta_categoria_config', function (Blueprint $table) {
            $table->id();
            $table->integer('anio')->unique();
            $table->decimal('uit', 10, 2); // Valor de la UIT del año
            $table->timestamps();
        });

        // Tramos de tasas progresivas
        Schema::create('quinta_categoria_tramos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('config_id')->constrained('quinta_categoria_config')->onDelete('cascade');
            $table->decimal('desde_uit', 5, 2); // Desde X UITs
            $table->decimal('hasta_uit', 5, 2)->nullable(); // Hasta X UITs (null = sin límite)
            $table->decimal('tasa', 5, 2); // Porcentaje (ej: 8.00)
            $table->integer('orden'); // Orden del tramo
            $table->timestamps();
        });

        // Gratificaciones por empleado
        Schema::create('gratificaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empleado_id')->constrained('empleados')->onDelete('cascade');
            $table->foreignId('periodo_id')->nullable()->constrained('periodos');
            $table->enum('tipo', ['JULIO', 'DICIEMBRE']);
            $table->integer('anio');
            $table->integer('meses_laborados')->default(6); // 1-6 para prorrateo
            $table->decimal('remuneracion_computable', 10, 2)->default(0); // sueldo + asig.fam + bono regular
            $table->decimal('monto_gratificacion', 10, 2)->default(0); // (rem_comp / 6) × meses
            $table->decimal('bonif_extraordinaria', 10, 2)->default(0); // 9% del monto
            $table->decimal('total', 10, 2)->default(0); // monto + bonif
            $table->boolean('pagado')->default(false);
            $table->date('fecha_pago')->nullable();
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->unique(['empleado_id', 'tipo', 'anio']);
        });

        // Agregar columna quinta_categoria a planilla_detalles
        Schema::table('planilla_detalles', function (Blueprint $table) {
            $table->decimal('quinta_categoria', 10, 2)->default(0)->after('descuento_afp_total');
        });
    }

    public function down(): void
    {
        Schema::table('planilla_detalles', function (Blueprint $table) {
            $table->dropColumn('quinta_categoria');
        });
        Schema::dropIfExists('gratificaciones');
        Schema::dropIfExists('quinta_categoria_tramos');
        Schema::dropIfExists('quinta_categoria_config');
    }
};
