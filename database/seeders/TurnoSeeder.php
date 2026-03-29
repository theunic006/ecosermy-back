<?php

namespace Database\Seeders;

use App\Models\Turno;
use Illuminate\Database\Seeder;

class TurnoSeeder extends Seeder
{
    public function run(): void
    {
        $turnos = [
            ['nombre' => '10x5', 'dias_trabajo' => 10, 'dias_descanso' => 5, 'horas_jornada' => 9.58, 'descripcion' => '10 días trabajo, 5 días libres'],
            ['nombre' => '14x7', 'dias_trabajo' => 14, 'dias_descanso' => 7, 'horas_jornada' => 9.14, 'descripcion' => '14 días trabajo, 7 días libres'],
            ['nombre' => '20x10', 'dias_trabajo' => 20, 'dias_descanso' => 10, 'horas_jornada' => 9.59, 'descripcion' => '20 días trabajo, 10 días libres'],
            ['nombre' => '5x2', 'dias_trabajo' => 5, 'dias_descanso' => 2, 'horas_jornada' => 8.00, 'descripcion' => 'Horario administrativo lunes a viernes'],
            ['nombre' => '6x1', 'dias_trabajo' => 6, 'dias_descanso' => 1, 'horas_jornada' => 8.00, 'descripcion' => 'Horario lunes a sábado'],
        ];

        foreach ($turnos as $turno) {
            Turno::firstOrCreate(['nombre' => $turno['nombre']], $turno);
        }
    }
}
