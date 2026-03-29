<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('empleado_cambios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empleado_id')->constrained('empleados')->cascadeOnDelete();
            $table->string('campo', 50);
            $table->string('campo_label', 100);
            $table->text('valor_anterior')->nullable();
            $table->text('valor_nuevo')->nullable();
            $table->unsignedBigInteger('modificado_por')->nullable();
            $table->timestamps();

            $table->index('empleado_id');
            $table->index('campo');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('empleado_cambios');
    }
};
