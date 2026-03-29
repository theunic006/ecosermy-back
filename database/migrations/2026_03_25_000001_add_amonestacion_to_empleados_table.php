<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('empleados', function (Blueprint $table) {
            $table->string('tipo_amonestacion', 50)->nullable()->after('concepto');
            $table->text('motivo_amonestacion')->nullable()->after('tipo_amonestacion');
            $table->date('fecha_amonestacion')->nullable()->after('motivo_amonestacion');
        });
    }

    public function down(): void
    {
        Schema::table('empleados', function (Blueprint $table) {
            $table->dropColumn(['tipo_amonestacion', 'motivo_amonestacion', 'fecha_amonestacion']);
        });
    }
};
