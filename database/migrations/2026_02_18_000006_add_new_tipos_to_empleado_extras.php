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
            $table->integer('n')->default(0)->after('tn')->comment('Nuevo');
            $table->integer('medio_dia')->default(0)->after('n')->comment('Trabajo Medio Día (0.5)');
            $table->integer('ls')->default(0)->after('dl')->comment('Licencia Sindical');
            $table->integer('lfa')->default(0)->after('v')->comment('Licencia Familiar');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('empleado_extras', function (Blueprint $table) {
            $table->dropColumn(['n', 'medio_dia', 'ls', 'lfa']);
        });
    }
};
