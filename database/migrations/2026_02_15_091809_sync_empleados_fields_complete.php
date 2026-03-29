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
        Schema::table('empleados', function (Blueprint $table) {
            // Agregar solo los campos que realmente faltan
            if (!Schema::hasColumn('empleados', 'tipo_contrato')) {
                $table->string('tipo_contrato')->nullable()->after('situacion_contractual');
            }
            if (!Schema::hasColumn('empleados', 'numero_hijos')) {
                $table->integer('numero_hijos')->default(0)->after('val_asig_familiar');
            }
            if (!Schema::hasColumn('empleados', 'cuenta_bancaria')) {
                $table->string('cuenta_bancaria')->nullable()->after('cuenta_haberes');
            }
            
            // Eliminar cussp ya que cuspp es el correcto
            if (Schema::hasColumn('empleados', 'cussp')) {
                $table->dropColumn('cussp');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('empleados', function (Blueprint $table) {
            $table->dropColumn(['tipo_contrato', 'numero_hijos', 'cuenta_bancaria']);
            $table->string('cussp')->nullable();
        });
    }
};
