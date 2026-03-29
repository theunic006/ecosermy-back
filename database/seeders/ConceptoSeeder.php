<?php

namespace Database\Seeders;

use App\Models\Concepto;
use Illuminate\Database\Seeder;

class ConceptoSeeder extends Seeder
{
    public function run(): void
    {
        $conceptos = [
            // Ingresos
            ['codigo' => 'I001', 'nombre' => 'Remuneración Básica', 'tipo' => 'INGRESO', 'es_remunerativo' => true, 'es_fijo' => true, 'orden' => 1],
            ['codigo' => 'I002', 'nombre' => 'Asignación Familiar', 'tipo' => 'INGRESO', 'es_remunerativo' => true, 'es_fijo' => true, 'orden' => 2],
            ['codigo' => 'I003', 'nombre' => 'Bonos Internos', 'tipo' => 'INGRESO', 'es_remunerativo' => true, 'orden' => 3],
            ['codigo' => 'I004', 'nombre' => 'Libres Trabajados', 'tipo' => 'INGRESO', 'es_remunerativo' => true, 'orden' => 4],
            ['codigo' => 'I005', 'nombre' => 'Vacaciones Trabajadas', 'tipo' => 'INGRESO', 'es_remunerativo' => true, 'orden' => 5],
            ['codigo' => 'I006', 'nombre' => 'Subsidios', 'tipo' => 'INGRESO', 'es_remunerativo' => false, 'afecto_essalud' => false, 'afecto_pensiones' => false, 'orden' => 6],
            ['codigo' => 'I007', 'nombre' => 'Otros Ingresos', 'tipo' => 'INGRESO', 'es_remunerativo' => true, 'orden' => 7],

            // Descuentos
            ['codigo' => 'D001', 'nombre' => 'ONP', 'tipo' => 'DESCUENTO', 'porcentaje' => 13.00, 'es_fijo' => true, 'orden' => 10],
            ['codigo' => 'D002', 'nombre' => 'AFP - Aporte Obligatorio', 'tipo' => 'DESCUENTO', 'porcentaje' => 10.00, 'es_fijo' => true, 'orden' => 11],
            ['codigo' => 'D003', 'nombre' => 'AFP - Comisión', 'tipo' => 'DESCUENTO', 'es_fijo' => true, 'orden' => 12],
            ['codigo' => 'D004', 'nombre' => 'AFP - Seguro', 'tipo' => 'DESCUENTO', 'es_fijo' => true, 'orden' => 13],
            ['codigo' => 'D005', 'nombre' => 'Descuento por Faltas', 'tipo' => 'DESCUENTO', 'orden' => 14],
            ['codigo' => 'D006', 'nombre' => 'Descuento por Permisos', 'tipo' => 'DESCUENTO', 'orden' => 15],
            ['codigo' => 'D007', 'nombre' => 'Descuento por Suspensiones', 'tipo' => 'DESCUENTO', 'orden' => 16],
            ['codigo' => 'D008', 'nombre' => 'Adelantos', 'tipo' => 'DESCUENTO', 'orden' => 17],
            ['codigo' => 'D009', 'nombre' => 'Préstamos', 'tipo' => 'DESCUENTO', 'orden' => 18],
            ['codigo' => 'D010', 'nombre' => 'Judicial', 'tipo' => 'DESCUENTO', 'orden' => 19],
            ['codigo' => 'D011', 'nombre' => 'Otros Descuentos', 'tipo' => 'DESCUENTO', 'orden' => 20],

            // Aportes del empleador
            ['codigo' => 'A001', 'nombre' => 'EsSalud', 'tipo' => 'APORTE_EMPLEADOR', 'porcentaje' => 9.00, 'es_fijo' => true, 'orden' => 30],
            ['codigo' => 'A002', 'nombre' => 'SCTR Salud', 'tipo' => 'APORTE_EMPLEADOR', 'orden' => 31],
            ['codigo' => 'A003', 'nombre' => 'SCTR Pensión', 'tipo' => 'APORTE_EMPLEADOR', 'orden' => 32],
        ];

        foreach ($conceptos as $concepto) {
            Concepto::firstOrCreate(['codigo' => $concepto['codigo']], $concepto);
        }
    }
}
