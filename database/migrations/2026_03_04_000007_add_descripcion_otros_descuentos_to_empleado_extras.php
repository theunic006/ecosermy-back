<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('empleado_extras', function (Blueprint $table) {
            $table->string('descripcion_otros_descuentos', 255)->nullable()->after('otros_descuentos');
        });
    }

    public function down(): void
    {
        Schema::table('empleado_extras', function (Blueprint $table) {
            $table->dropColumn('descripcion_otros_descuentos');
        });
    }
};
