<?php

namespace Database\Seeders;

use App\Models\Afp;
use Illuminate\Database\Seeder;

class AfpSeeder extends Seeder
{
    public function run(): void
    {
        $afps = [
            ['nombre' => 'AFP Integra', 'comision_flujo' => 1.55, 'comision_mixta' => 0.82, 'prima_seguro' => 1.84, 'aporte_obligatorio' => 10.00],
            ['nombre' => 'AFP Profuturo', 'comision_flujo' => 1.69, 'comision_mixta' => 1.07, 'prima_seguro' => 1.84, 'aporte_obligatorio' => 10.00],
            ['nombre' => 'AFP Prima', 'comision_flujo' => 1.60, 'comision_mixta' => 0.18, 'prima_seguro' => 1.84, 'aporte_obligatorio' => 10.00],
            ['nombre' => 'AFP Habitat', 'comision_flujo' => 1.35, 'comision_mixta' => 0.38, 'prima_seguro' => 1.84, 'aporte_obligatorio' => 10.00],
        ];

        foreach ($afps as $afp) {
            Afp::firstOrCreate(['nombre' => $afp['nombre']], $afp);
        }
    }
}
