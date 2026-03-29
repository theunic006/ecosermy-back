<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('empleados', function (Blueprint $table) {
            $table->dropForeign(['afp_id']);
            $table->dropColumn(['sistema_pensiones', 'afp_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('empleados', function (Blueprint $table) {
            $table->enum('sistema_pensiones', ['ONP', 'AFP'])->nullable();
            $table->foreignId('afp_id')->nullable()->constrained('afps')->nullOnDelete();
        });
    }
};
