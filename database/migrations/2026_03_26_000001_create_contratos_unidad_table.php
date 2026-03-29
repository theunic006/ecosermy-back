<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contratos_unidad', function (Blueprint $table) {
            $table->id();
            $table->string('unidad', 50);   // OFICINA CENTRAL, VOLCAN, ALPAYANA, CHINALCO
            $table->text('descripcion');
            $table->timestamps();

            $table->index('unidad');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contratos_unidad');
    }
};
