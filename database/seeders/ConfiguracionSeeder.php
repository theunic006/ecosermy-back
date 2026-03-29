<?php

namespace Database\Seeders;

use App\Models\Configuracion;
use Illuminate\Database\Seeder;

class ConfiguracionSeeder extends Seeder
{
    public function run(): void
    {
        $configs = [
            ['clave' => 'rmv', 'valor' => '1025', 'descripcion' => 'Remuneración Mínima Vital', 'tipo' => 'number'],
            ['clave' => 'uit', 'valor' => '5150', 'descripcion' => 'Unidad Impositiva Tributaria', 'tipo' => 'number'],
            ['clave' => 'tasa_onp', 'valor' => '13', 'descripcion' => 'Tasa ONP (%)', 'tipo' => 'number'],
            ['clave' => 'tasa_essalud', 'valor' => '9', 'descripcion' => 'Tasa EsSalud (%)', 'tipo' => 'number'],
            ['clave' => 'asignacion_familiar_porcentaje', 'valor' => '10', 'descripcion' => 'Porcentaje de Asignación Familiar sobre RMV', 'tipo' => 'number'],
            ['clave' => 'ruc_empresa', 'valor' => '20000000001', 'descripcion' => 'RUC de la empresa', 'tipo' => 'string'],
            ['clave' => 'razon_social', 'valor' => 'ECOSERMY S.A.C.', 'descripcion' => 'Razón social de la empresa', 'tipo' => 'string'],
            ['clave' => 'direccion_empresa', 'valor' => '', 'descripcion' => 'Dirección de la empresa', 'tipo' => 'string'],
        ];

        foreach ($configs as $config) {
            Configuracion::firstOrCreate(['clave' => $config['clave']], $config);
        }
    }
}
