<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('descuentos_judiciales', function (Blueprint $table) {
            $table->string('numero_cuenta_beneficiario', 30)->nullable()->after('juzgado');
        });
    }

    public function down(): void
    {
        Schema::table('descuentos_judiciales', function (Blueprint $table) {
            $table->dropColumn('numero_cuenta_beneficiario');
        });
    }
};
