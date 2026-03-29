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
        Schema::create('sistemas_pensiones', function (Blueprint $table) {
            $table->id();
            $table->enum('tipo', ['ONP', 'AFP'])->comment('Tipo de sistema: ONP o AFP');
            $table->string('nombre', 100)->comment('Nombre del sistema de pensiones');
            $table->decimal('porcentaje', 5, 2)->default(0)->comment('Porcentaje de aporte');
            $table->decimal('valor', 8, 2)->default(0)->comment('Valor fijo en soles');
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sistemas_pensiones');
    }
};
