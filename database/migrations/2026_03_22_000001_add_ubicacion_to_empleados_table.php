<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('empleados', function (Blueprint $table) {
            $table->string('pais', 100)->default('PERÚ')->after('direccion');
            $table->string('departamento', 100)->nullable()->after('pais');
            $table->string('provincia', 100)->nullable()->after('departamento');
            $table->string('distrito', 100)->nullable()->after('provincia');
        });
    }

    public function down(): void
    {
        Schema::table('empleados', function (Blueprint $table) {
            $table->dropColumn(['pais', 'departamento', 'provincia', 'distrito']);
        });
    }
};
