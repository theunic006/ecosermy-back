<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('empleado_extras', function (Blueprint $table) {
            $table->string('detalle_bono', 200)->nullable()->after('bono');
            $table->string('detalle_movilidad', 200)->nullable()->after('viaticos');
            $table->string('detalle_alimentacion', 200)->nullable()->after('alimentacion');
        });
    }

    public function down(): void
    {
        Schema::table('empleado_extras', function (Blueprint $table) {
            $table->dropColumn(['detalle_bono', 'detalle_movilidad', 'detalle_alimentacion']);
        });
    }
};
