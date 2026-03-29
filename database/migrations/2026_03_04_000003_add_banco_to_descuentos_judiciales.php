<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('descuentos_judiciales', function (Blueprint $table) {
            $table->string('banco_beneficiario', 50)->nullable()->after('numero_cuenta_beneficiario');
        });
    }

    public function down(): void
    {
        Schema::table('descuentos_judiciales', function (Blueprint $table) {
            $table->dropColumn('banco_beneficiario');
        });
    }
};
