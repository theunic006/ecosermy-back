<?php

namespace Database\Seeders;

use App\Models\Area;
use Illuminate\Database\Seeder;

class AreaSeeder extends Seeder
{
    public function run(): void
    {
        // No eliminar áreas existentes para evitar romper foreign keys
        // Solo actualizar o crear las áreas necesarias
        
        $areas = [
            'RELAVERA',
            'RELAVERA-COCAYA',
            'SG-LOGISTICA VOLCAN',
            'RELAVERA-DT',
            'COMERCIALES',
            'LOGISTICA-ECOSERMY',
            'COMEDOR',
            'OBRAS CIVILES',
            'MANTENIMIENTO',
            'SERVICIOS GENERALES',
            'SEGURIDAD-VIGILANCIA',
            'ENCAPSULADOS',
            'LIMPIEZA',
            'MANTENIMIENTO-VEHICULO LIVIANOS',
            'SG-MINA-COCAYA',
            'ADMINISTRACION',
            'SEGURIDAD',
            'MANTENIMIENTO-BUSES',
            'OFICINA TECNICA',
            'BIENESTAR SOCIAL- PRACTICANTE',
            'SG-PLANTA',
            'CADENA DE SUMINISTRO',
            'ALPAYANA',
            'COMERCIAL',
            'SG-MINA',
            'TRANSPORTE',
            'CONTABILIDAD',
            'PLANTA',
            'MANTENIMIENTO-BUSES-COCAYA',
            'RELAVERA-JUNTA',
            'COCAYA',
            'BIENESTAR SOCIAL',
            'COSTOS',
            'IZAJE/GRUA',
            'SUPERVISION',
            'PROYECTOS',
            'TINCOCANCHA',
            'LEGAL',
            'BIENESTAR',
            'RECURSOS HUMANOS',
            'RELAVERA - P.PISO',
            'RELAVERA - OPERADORES',
            'RELAVERA - OP. VOLQUETES',
            'RELAVERA - DT',
            'RELAVERA - D6',
            'GERENCIA',
        ];

        foreach ($areas as $nombre) {
            Area::firstOrCreate(
                ['nombre' => $nombre],
                [
                    'descripcion' => null,
                    'activo' => true
                ]
            );
        }
    }
}
