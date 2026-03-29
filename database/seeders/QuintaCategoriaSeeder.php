<?php

namespace Database\Seeders;

use App\Models\QuintaCategoriaConfig;
use App\Models\QuintaCategoriaTremo;
use Illuminate\Database\Seeder;

class QuintaCategoriaSeeder extends Seeder
{
    public function run(): void
    {
        // Datos históricos de UIT
        $uitHistorico = [
            ['anio' => 2015, 'uit' => 3850.00, 'base_legal' => 'D.S. N° 374-2014-EF'],
            ['anio' => 2016, 'uit' => 3950.00, 'base_legal' => 'D.S. N° 397-2015-EF'],
            ['anio' => 2017, 'uit' => 4050.00, 'base_legal' => 'D.S. N° 353-2016-EF'],
            ['anio' => 2018, 'uit' => 4150.00, 'base_legal' => 'D.S. N° 380-2017-EF'],
            ['anio' => 2019, 'uit' => 4200.00, 'base_legal' => 'D.S. N° 298-2018-EF'],
            ['anio' => 2020, 'uit' => 4300.00, 'base_legal' => 'D.S. N° 380-2019-EF'],
            ['anio' => 2021, 'uit' => 4400.00, 'base_legal' => 'D.S. N° 392-2020-EF'],
            ['anio' => 2022, 'uit' => 4600.00, 'base_legal' => 'D.S. N° 398-2021-EF'],
            ['anio' => 2023, 'uit' => 4950.00, 'base_legal' => 'D.S. N° 309-2022-EF'],
            ['anio' => 2024, 'uit' => 5150.00, 'base_legal' => 'D.S. N° 309-2023-EF'],
            ['anio' => 2025, 'uit' => 5350.00, 'base_legal' => 'D.S. N° 260-2024-EF'],
            ['anio' => 2026, 'uit' => 5500.00, 'base_legal' => 'D.S. N° 301-2025-EF'],
        ];

        foreach ($uitHistorico as $data) {
            $config = QuintaCategoriaConfig::updateOrCreate(
                ['anio' => $data['anio']],
                ['uit' => $data['uit'], 'base_legal' => $data['base_legal']]
            );

            // Crear tramos solo si no existen
            if ($config->tramos()->count() === 0) {
                $tramos = [
                    ['desde_uit' => 0,  'hasta_uit' => 5,    'tasa' => 8,  'orden' => 1],
                    ['desde_uit' => 5,  'hasta_uit' => 20,   'tasa' => 14, 'orden' => 2],
                    ['desde_uit' => 20, 'hasta_uit' => 35,   'tasa' => 17, 'orden' => 3],
                    ['desde_uit' => 35, 'hasta_uit' => 45,   'tasa' => 20, 'orden' => 4],
                    ['desde_uit' => 45, 'hasta_uit' => null,  'tasa' => 30, 'orden' => 5],
                ];

                foreach ($tramos as $tramo) {
                    QuintaCategoriaTremo::create(array_merge($tramo, ['config_id' => $config->id]));
                }
            }
        }
    }
}
