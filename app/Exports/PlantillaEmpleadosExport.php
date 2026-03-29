<?php

namespace App\Exports;

use App\Models\Cargo;
use App\Models\Area;
use App\Models\Turno;
use App\Models\SistemaPension;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class PlantillaEmpleadosExport implements WithMultipleSheets
{
    public function sheets(): array
    {
        return [
            'EMPLEADOS' => new PlantillaEmpleadosSheet(),
            'CATALOGOS' => new CatalogosSheet(),
        ];
    }
}
