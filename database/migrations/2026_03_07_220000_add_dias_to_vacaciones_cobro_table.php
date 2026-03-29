<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vacaciones_cobro', function (Blueprint $table) {
            $table->integer('dias')->nullable()->after('detalle');
        });
    }

    public function down(): void
    {
        Schema::table('vacaciones_cobro', function (Blueprint $table) {
            $table->dropColumn('dias');
        });
    }
};
