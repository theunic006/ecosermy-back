<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sistemas_pensiones', function (Blueprint $table) {
            $table->dropColumn(['porcentaje', 'valor']);
        });
    }

    public function down(): void
    {
        Schema::table('sistemas_pensiones', function (Blueprint $table) {
            $table->decimal('porcentaje', 5, 2)->default(0);
            $table->decimal('valor', 10, 2)->default(0);
        });
    }
};
