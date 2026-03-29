<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('empleados', function (Blueprint $table) {
            $table->unsignedBigInteger('contrato_unidad_id')->nullable()->after('unidad');
            $table->foreign('contrato_unidad_id')
                  ->references('id')
                  ->on('contratos_unidad')
                  ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('empleados', function (Blueprint $table) {
            $table->dropForeign(['contrato_unidad_id']);
            $table->dropColumn('contrato_unidad_id');
        });
    }
};
