<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contratos_historial', function (Blueprint $table) {
            // Estado del proceso de contrato
            $table->string('estado_proceso', 30)->default('borrador')
                ->after('situacion')
                ->comment('borrador|pendiente_firma|firmado|no_renovado');

            // Ruta al PDF firmado escaneado
            $table->string('documento_firmado_ruta', 500)->nullable()
                ->after('estado_proceso');

            // Motivo de no renovación
            $table->text('motivo_no_renovacion')->nullable()
                ->after('documento_firmado_ruta');

            // Quién tomó la decisión (renovar o no renovar)
            $table->unsignedBigInteger('decidido_por')->nullable()
                ->after('motivo_no_renovacion');

            // Fecha de la decisión
            $table->date('fecha_decision')->nullable()
                ->after('decidido_por');

            $table->foreign('decidido_por')
                ->references('id')->on('users')
                ->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('contratos_historial', function (Blueprint $table) {
            $table->dropForeign(['decidido_por']);
            $table->dropColumn([
                'estado_proceso',
                'documento_firmado_ruta',
                'motivo_no_renovacion',
                'decidido_por',
                'fecha_decision',
            ]);
        });
    }
};
