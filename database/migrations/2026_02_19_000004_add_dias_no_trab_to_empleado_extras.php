<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('empleado_extras', function (Blueprint $table) {
            $table->decimal('dias_no_trab', 5, 1)->default(0)->after('d_extra');
        });
    }

    public function down(): void
    {
        Schema::table('empleado_extras', function (Blueprint $table) {
            $table->dropColumn('dias_no_trab');
        });
    }
};
