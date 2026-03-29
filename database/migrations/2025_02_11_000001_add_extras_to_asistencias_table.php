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
        Schema::table('asistencias', function (Blueprint $table) {
            $table->decimal('bono', 8, 2)->default(0)->after('observacion')->comment('Bono diario');
            $table->decimal('viaticos', 8, 2)->default(0)->after('bono')->comment('Viáticos diarios');
            $table->decimal('alimentacion', 8, 2)->default(0)->after('viaticos')->comment('Alimentación diaria');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('asistencias', function (Blueprint $table) {
            $table->dropColumn(['bono', 'viaticos', 'alimentacion']);
        });
    }
};
