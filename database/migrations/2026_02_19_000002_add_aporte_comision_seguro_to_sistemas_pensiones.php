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
        Schema::table('sistemas_pensiones', function (Blueprint $table) {
            // Agregar columnas para AFP según la imagen
            $table->decimal('aporte', 5, 2)->default(0)->after('porcentaje')->comment('Porcentaje de aporte (ej: 10.00%)');
            $table->decimal('comision', 5, 2)->default(0)->after('aporte')->comment('Porcentaje de comisión (ej: 1.47%)');
            $table->decimal('seguro', 5, 2)->default(0)->after('comision')->comment('Porcentaje de seguro (ej: 1.37%)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sistemas_pensiones', function (Blueprint $table) {
            $table->dropColumn(['aporte', 'comision', 'seguro']);
        });
    }
};
