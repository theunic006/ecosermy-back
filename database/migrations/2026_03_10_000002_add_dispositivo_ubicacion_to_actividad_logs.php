<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('actividad_logs', function (Blueprint $table) {
            $table->string('dispositivo', 200)->nullable()->after('user_agent');   // "Chrome 120 · Windows 10"
            $table->string('ubicacion', 300)->nullable()->after('dispositivo');    // "Lima, Lima, Peru"
        });
    }

    public function down(): void
    {
        Schema::table('actividad_logs', function (Blueprint $table) {
            $table->dropColumn(['dispositivo', 'ubicacion']);
        });
    }
};
