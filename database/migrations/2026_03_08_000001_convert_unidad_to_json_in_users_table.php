<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Convertir valores string existentes a JSON array
        DB::table('users')->whereNotNull('unidad')->get()->each(function ($user) {
            $val = $user->unidad;
            // Verificar si ya es un JSON array válido
            $decoded = json_decode($val, true);
            if (!is_array($decoded)) {
                // Convertir string simple a array JSON
                DB::table('users')->where('id', $user->id)->update([
                    'unidad' => json_encode([$val]),
                ]);
            }
        });

        // Cambiar columna a text para soportar JSON arrays más largos
        Schema::table('users', function (Blueprint $table) {
            $table->text('unidad')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Revertir: tomar primer elemento del array JSON y guardarlo como string
        DB::table('users')->whereNotNull('unidad')->get()->each(function ($user) {
            $decoded = json_decode($user->unidad, true);
            if (is_array($decoded)) {
                DB::table('users')->where('id', $user->id)->update([
                    'unidad' => $decoded[0] ?? null,
                ]);
            }
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('unidad', 100)->nullable()->change();
        });
    }
};
