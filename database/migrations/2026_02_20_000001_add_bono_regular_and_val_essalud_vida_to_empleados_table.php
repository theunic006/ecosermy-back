<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('empleados', function (Blueprint $table) {
            $table->decimal('bono_regular', 10, 2)->default(0)->after('contrato_fin');
            $table->decimal('val_essalud_vida', 10, 2)->default(0)->after('essalud_vida');
        });
    }

    public function down(): void
    {
        Schema::table('empleados', function (Blueprint $table) {
            $table->dropColumn(['bono_regular', 'val_essalud_vida']);
        });
    }
};
