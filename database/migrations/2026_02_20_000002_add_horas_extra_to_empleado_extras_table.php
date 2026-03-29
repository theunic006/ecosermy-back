<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('empleado_extras', function (Blueprint $table) {
            $table->time('hora_extra_inicio')->nullable()->after('alimentacion');
            $table->time('hora_extra_fin')->nullable()->after('hora_extra_inicio');
            $table->decimal('hora_extra_total', 8, 2)->default(0)->after('hora_extra_fin');
        });
    }

    public function down(): void
    {
        Schema::table('empleado_extras', function (Blueprint $table) {
            $table->dropColumn(['hora_extra_inicio', 'hora_extra_fin', 'hora_extra_total']);
        });
    }
};
