<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PeriodosSeeder extends Seeder
{
    /**
     * Crea periodos para todos los meses del 2026 que aún no existan.
     */
    public function run(): void
    {
        $anio = 2026;

        for ($mes = 1; $mes <= 12; $mes++) {
            DB::table('periodos')->insertOrIgnore([
                'mes'        => $mes,
                'anio'       => $anio,
                'estado'     => 'ABIERTO',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->command->info('✅ Periodos 2026 (enero–diciembre) creados o ya existentes.');
    }
}
