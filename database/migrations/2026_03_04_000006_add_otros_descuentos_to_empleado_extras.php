<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('empleado_extras', function (Blueprint $table) {
            $table->decimal('otros_descuentos', 10, 2)->nullable()->default(0)->after('rem_bruta');
        });
    }

    public function down(): void
    {
        Schema::table('empleado_extras', function (Blueprint $table) {
            $table->dropColumn('otros_descuentos');
        });
    }
};
