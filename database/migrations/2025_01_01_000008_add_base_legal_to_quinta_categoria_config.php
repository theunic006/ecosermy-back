<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quinta_categoria_config', function (Blueprint $table) {
            $table->string('base_legal', 100)->nullable()->after('uit');
        });
    }

    public function down(): void
    {
        Schema::table('quinta_categoria_config', function (Blueprint $table) {
            $table->dropColumn('base_legal');
        });
    }
};
