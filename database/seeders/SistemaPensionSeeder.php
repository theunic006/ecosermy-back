<?php

namespace Database\Seeders;

use App\Models\SistemaPension;
use Illuminate\Database\Seeder;

class SistemaPensionSeeder extends Seeder
{
    public function run(): void
    {
        $sistemas = [
            // ONP
            [
                'tipo' => 'ONP',
                'nombre' => 'DL 19990 - SIST NAC DE PENS - ONP',
                'aporte' => 13.00,
                'comision' => 0,
                'seguro' => 0,
                'activo' => true
            ],
            // AFPs - Integra
            [
                'tipo' => 'AFP',
                'nombre' => 'AFP/INTEGRA-MIXTA',
                'aporte' => 10.00,
                'comision' => 1.55,
                'seguro' => 1.37,
                'activo' => true
            ],
            [
                'tipo' => 'AFP',
                'nombre' => 'AFP/INTEGRA-FLUJO',
                'aporte' => 10.00,
                'comision' => 0.82,
                'seguro' => 1.37,
                'activo' => true
            ],
            // AFPs - Profuturo
            [
                'tipo' => 'AFP',
                'nombre' => 'AFP/PROFUTURO-MIXTA',
                'aporte' => 10.00,
                'comision' => 1.69,
                'seguro' => 1.37,
                'activo' => true
            ],
            [
                'tipo' => 'AFP',
                'nombre' => 'AFP/PROFUTURO-FLUJO',
                'aporte' => 10.00,
                'comision' => 1.60,
                'seguro' => 1.37,
                'activo' => true
            ],
            // AFPs - Prima
            [
                'tipo' => 'AFP',
                'nombre' => 'AFP/PRIMA-MIXTA',
                'aporte' => 10.00,
                'comision' => 1.60,
                'seguro' => 1.37,
                'activo' => true
            ],
            [
                'tipo' => 'AFP',
                'nombre' => 'AFP/PRIMA-FLUJO',
                'aporte' => 10.00,
                'comision' => 1.25,
                'seguro' => 1.37,
                'activo' => true
            ],
            // AFPs - Habitat
            [
                'tipo' => 'AFP',
                'nombre' => 'AFP/HABITAT-MIXTA',
                'aporte' => 10.00,
                'comision' => 1.47,
                'seguro' => 1.37,
                'activo' => true
            ],
            [
                'tipo' => 'AFP',
                'nombre' => 'AFP/HABITAT-FLUJO',
                'aporte' => 10.00,
                'comision' => 1.47,
                'seguro' => 1.37,
                'activo' => true
            ],
        ];

        foreach ($sistemas as $sistema) {
            SistemaPension::updateOrCreate(
                ['nombre' => $sistema['nombre']],
                $sistema
            );
        }
    }
}
