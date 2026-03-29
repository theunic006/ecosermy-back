<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class PlantillaEmpleadosSheet implements FromArray, WithTitle, WithHeadings, WithStyles, WithColumnWidths
{
    public function title(): string
    {
        return 'EMPLEADOS';
    }

    public function headings(): array
    {
        return [
            'apellidos',
            'nombres',
            'dni',
            'fecha_nacimiento',
            'sexo',
            'estado_civil',
            'grado_instruccion',
            'direccion',
            'celular',
            'email',
            'cargo',
            'area',
            'unidad',
            'turno',
            'categoria',
            'sueldo_base',
            'fecha_ingreso',
            'situacion_contractual',
            'tipo_contrato',
            'contrato_inicio',
            'contrato_fin',
            'bono_regular',
            'tiene_asig_familiar',
            'val_asig_familiar',
            'numero_hijos',
            'sistema_pension',
            'cuspp',
            'essalud_vida',
            'banco',
            'cuenta_bancaria',
            'cci',
        ];
    }

    public function array(): array
    {
        // Fila de ejemplo
        return [
            [
                'GARCIA LOPEZ',         // apellidos
                'JUAN CARLOS',          // nombres
                '12345678',             // dni
                '1990-01-15',           // fecha_nacimiento (YYYY-MM-DD)
                'M',                    // sexo (M/F)
                'SOLTERO',              // estado_civil
                'SECUNDARIA',           // grado_instruccion
                'AV. EJEMPLO 123',      // direccion
                '999888777',            // celular
                'ejemplo@correo.com',   // email
                'Operador de Planta',   // cargo (nombre exacto de hoja CATALOGOS)
                'Planta',               // area (nombre exacto de hoja CATALOGOS)
                'UNIDAD1',              // unidad
                '14x7',                 // turno (nombre exacto de hoja CATALOGOS)
                'A',                    // categoria (A/B/C)
                '2500.00',              // sueldo_base
                '2024-01-01',           // fecha_ingreso (YYYY-MM-DD)
                'VIGENTE',              // situacion_contractual (VIGENTE/CESADO/SUSPENDIDO/NUEVO)
                'PLAZO FIJO',           // tipo_contrato
                '2024-01-01',           // contrato_inicio (YYYY-MM-DD)
                '2025-01-01',           // contrato_fin (YYYY-MM-DD)
                '0.00',                 // bono_regular
                'NO',                   // tiene_asig_familiar (SI/NO)
                '0.00',                 // val_asig_familiar
                '0',                    // numero_hijos
                'ONP',                  // sistema_pension (nombre exacto de hoja CATALOGOS)
                '',                     // cuspp
                'NO',                   // essalud_vida (SI/NO)
                'BCP',                  // banco
                '123456789012',         // cuenta_bancaria
                '00212345678901234567', // cci
            ],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 20, 'B' => 20, 'C' => 12, 'D' => 15, 'E' => 8,
            'F' => 14, 'G' => 18, 'H' => 25, 'I' => 14, 'J' => 25,
            'K' => 30, 'L' => 25, 'M' => 12, 'N' => 10, 'O' => 12,
            'P' => 14, 'Q' => 15, 'R' => 20, 'S' => 16, 'T' => 15,
            'U' => 15, 'V' => 14, 'W' => 18, 'X' => 16, 'Y' => 14,
            'Z' => 22, 'AA' => 22, 'AB' => 12, 'AC' => 10,
            'AD' => 20, 'AE' => 22,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $lastCol = 'AE';
        
        // Header style
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '2563EB']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);

        // Fila ejemplo style
        $sheet->getStyle("A2:{$lastCol}2")->applyFromArray([
            'font' => ['italic' => true, 'color' => ['rgb' => '6B7280']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F3F4F6']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);

        // Autofilter
        $sheet->setAutoFilter("A1:{$lastCol}1");

        // Freeze first row
        $sheet->freezePane('A2');

        return [];
    }
}
