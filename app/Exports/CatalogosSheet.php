<?php

namespace App\Exports;

use App\Models\Cargo;
use App\Models\Area;
use App\Models\Turno;
use App\Models\SistemaPension;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class CatalogosSheet implements FromArray, WithTitle, WithHeadings, WithStyles, WithColumnWidths
{
    public function title(): string
    {
        return 'CATALOGOS';
    }

    public function headings(): array
    {
        return ['CARGOS', 'ÁREAS', 'TURNOS', 'SISTEMAS PENSIÓN'];
    }

    public function array(): array
    {
        $cargos = Cargo::orderBy('nombre')->pluck('nombre')->toArray();
        $areas = Area::orderBy('nombre')->pluck('nombre')->toArray();
        $turnos = Turno::orderBy('nombre')->pluck('nombre')->toArray();
        $pensiones = SistemaPension::orderBy('nombre')->pluck('nombre')->toArray();

        $maxRows = max(count($cargos), count($areas), count($turnos), count($pensiones));

        $data = [];
        for ($i = 0; $i < $maxRows; $i++) {
            $data[] = [
                $cargos[$i] ?? '',
                $areas[$i] ?? '',
                $turnos[$i] ?? '',
                $pensiones[$i] ?? '',
            ];
        }

        return $data;
    }

    public function columnWidths(): array
    {
        return [
            'A' => 45,
            'B' => 35,
            'C' => 15,
            'D' => 25,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A1:D1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '059669']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);

        return [];
    }
}
