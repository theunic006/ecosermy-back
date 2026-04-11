<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('liquidaciones', function (Blueprint $table) {
            $table->string('otros_ingresos_descripcion', 255)
                  ->nullable()
                  ->after('otros_ingresos');

            $table->decimal('otros_ingresos_descuento_pension', 10, 2)
                  ->default(0)
                  ->after('otros_ingresos_descripcion');
        });
    }

    public function down(): void
    {
        Schema::table('liquidaciones', function (Blueprint $table) {
            $table->dropColumn(['otros_ingresos_descripcion', 'otros_ingresos_descuento_pension']);
        });
    }
};
