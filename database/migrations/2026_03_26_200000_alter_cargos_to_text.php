<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cargos', function (Blueprint $table) {
            // Quitar índice sobre nombre (impide cambiar a TEXT)
            $table->dropIndex(['nombre']);
        });

        Schema::table('cargos', function (Blueprint $table) {
            $table->text('nombre')->change();
            $table->text('descripcion')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('cargos', function (Blueprint $table) {
            $table->string('nombre')->change();
            $table->string('descripcion')->nullable()->change();
        });

        Schema::table('cargos', function (Blueprint $table) {
            $table->index('nombre');
        });
    }
};
