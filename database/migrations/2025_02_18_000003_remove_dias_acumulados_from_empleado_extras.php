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
        Schema::table('empleado_extras', function (Blueprint $table) {
            $table->dropColumn('dias_acumulados');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('empleado_extras', function (Blueprint $table) {
            $table->decimal('dias_acumulados', 4, 2)->default(0)->after('alimentacion')->comment('Días acumulados por LT pendientes de uso');
        });
    }
};
