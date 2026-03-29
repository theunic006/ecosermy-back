<?php

namespace App\Imports;

use App\Models\Empleado;
use App\Models\Cargo;
use App\Models\Area;
use App\Models\Turno;
use App\Models\SistemaPension;
use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class EmpleadosImport implements WithMultipleSheets
{
    public array $resultados = [];
    public array $errores = [];
    public int $importados = 0;

    public function sheets(): array
    {
        return [
            'EMPLEADOS' => new EmpleadosSheet($this),
        ];
    }
}

class EmpleadosSheet implements ToArray, WithHeadingRow
{
    private EmpleadosImport $parent;
    private array $cargosMap;
    private array $areasMap;
    private array $turnosMap;
    private array $pensionesMap;

    public function __construct(EmpleadosImport $parent)
    {
        $this->parent = $parent;

        // Mapear nombres a IDs (case-insensitive, espacios normalizados)
        $this->cargosMap = Cargo::all()->pluck('id', 'nombre')
            ->mapWithKeys(fn($id, $nombre) => [$this->normalizar($nombre) => $id])->toArray();

        $this->areasMap = Area::all()->pluck('id', 'nombre')
            ->mapWithKeys(fn($id, $nombre) => [$this->normalizar($nombre) => $id])->toArray();

        $this->turnosMap = Turno::all()->pluck('id', 'nombre')
            ->mapWithKeys(fn($id, $nombre) => [$this->normalizar($nombre) => $id])->toArray();

        $this->pensionesMap = SistemaPension::all()->pluck('id', 'nombre')
            ->mapWithKeys(fn($id, $nombre) => [$this->normalizar($nombre) => $id])->toArray();
    }

    /**
     * Normalizar string: mayúsculas UTF-8, sin tildes, trim (incluyendo nbsp) y espacios dobles → simples
     */
    private function normalizar(string $valor): string
    {
        // Reemplazar non-breaking spaces y otros espacios especiales por espacio normal
        $valor = str_replace(["\xc2\xa0", "\xc2\x80", "\xe2\x80\x8b", "\t"], ' ', $valor);
        $valor = mb_strtoupper(trim($valor), 'UTF-8');
        // Quitar tildes y caracteres especiales para comparación flexible
        $valor = str_replace(
            ['Á','É','Í','Ó','Ú','Ü','Ñ','À','È','Ì','Ò','Ù','Â','Ê','Î','Ô','Û'],
            ['A','E','I','O','U','U','N','A','E','I','O','U','A','E','I','O','U'],
            $valor
        );
        return preg_replace('/\s+/', ' ', trim($valor));
    }

    public function array(array $rows)
    {
        foreach ($rows as $index => $row) {
            $fila = $index + 2; // +2 porque heading es fila 1

            // Saltar filas vacías
            $apellidos = trim($row['apellidos'] ?? '');
            $nombres = trim($row['nombres'] ?? '');
            if (empty($apellidos) && empty($nombres)) {
                continue;
            }

            // Validaciones básicas
            $erroresFila = [];
            if (empty($apellidos)) $erroresFila[] = 'apellidos vacío';
            if (empty($nombres)) $erroresFila[] = 'nombres vacío';

            $dni = trim($row['dni'] ?? '');
            if (empty($dni)) {
                $erroresFila[] = 'dni vacío';
            } elseif (strlen($dni) !== 8) {
                $erroresFila[] = 'dni debe tener 8 dígitos';
            }

            // Verificar DNI duplicado
            if (!empty($dni) && Empleado::where('dni', $dni)->exists()) {
                $erroresFila[] = "DNI {$dni} ya existe en la base de datos";
            }

            // Mapear cargo
            $cargoNombre = $this->normalizar($row['cargo'] ?? '');
            $cargoId = $this->cargosMap[$cargoNombre] ?? null;
            if (!empty($row['cargo']) && !$cargoId) {
                $erroresFila[] = "cargo '{$row['cargo']}' no encontrado";
            }

            // Mapear área
            $areaNombre = $this->normalizar($row['area'] ?? '');
            $areaId = $this->areasMap[$areaNombre] ?? null;
            if (!empty($row['area']) && !$areaId) {
                $erroresFila[] = "área '{$row['area']}' no encontrada";
            }

            // Mapear turno
            $turnoNombre = $this->normalizar($row['turno'] ?? '');
            $turnoId = $this->turnosMap[$turnoNombre] ?? null;
            if (!empty($row['turno']) && !$turnoId) {
                $erroresFila[] = "turno '{$row['turno']}' no encontrado";
            }

            // Mapear sistema pensión
            $pensionNombre = $this->normalizar($row['sistema_pension'] ?? '');
            $pensionId = $this->pensionesMap[$pensionNombre] ?? null;
            if (!empty($row['sistema_pension']) && !$pensionId) {
                $erroresFila[] = "sistema pensión '{$row['sistema_pension']}' no encontrado";
            }

            if (!empty($erroresFila)) {
                $this->parent->errores[] = "Fila {$fila} ({$apellidos}, {$nombres}): " . implode(', ', $erroresFila);
                continue;
            }

            // Parsear fechas
            $fechaNacimiento = $this->parseFecha($row['fecha_nacimiento'] ?? null);
            $fechaIngreso = $this->parseFecha($row['fecha_ingreso'] ?? null);
            $contratoInicio = $this->parseFecha($row['contrato_inicio'] ?? null);
            $contratoFin = $this->parseFecha($row['contrato_fin'] ?? null);

            // Parsear booleans
            $tieneAsigFam = in_array(mb_strtoupper(trim($row['tiene_asig_familiar'] ?? '')), ['SI', 'SÍ', 'YES', '1', 'TRUE']);
            $essaludVida = in_array(mb_strtoupper(trim($row['essalud_vida'] ?? '')), ['SI', 'SÍ', 'YES', '1', 'TRUE']);

            $sueldoBase = floatval($row['sueldo_base'] ?? 0);
            $valAsigFam = $tieneAsigFam ? (floatval($row['val_asig_familiar'] ?? 0) ?: 113) : 0;
            $bonoRegular = floatval($row['bono_regular'] ?? 0);

            try {
                Empleado::create([
                    'codigo_trabajador' => Empleado::generarCodigo(),
                    'apellidos' => mb_strtoupper($apellidos),
                    'nombres' => mb_strtoupper($nombres),
                    'dni' => $dni,
                    'fecha_nacimiento' => $fechaNacimiento,
                    'sexo' => mb_strtoupper(trim($row['sexo'] ?? 'M')),
                    'estado_civil' => mb_strtoupper(trim($row['estado_civil'] ?? '')),
                    'grado_instruccion' => mb_strtoupper(trim($row['grado_instruccion'] ?? '')),
                    'direccion' => trim($row['direccion'] ?? ''),
                    'celular' => trim($row['celular'] ?? ''),
                    'email' => trim($row['email'] ?? ''),
                    'cargo_id' => $cargoId,
                    'area_id' => $areaId,
                    'unidad' => trim($row['unidad'] ?? ''),
                    'turno_id' => $turnoId,
                    'categoria' => mb_strtoupper(trim($row['categoria'] ?? '')),
                    'sueldo_base' => $sueldoBase,
                    'fecha_ingreso' => $fechaIngreso,
                    'situacion_contractual' => mb_strtoupper(trim($row['situacion_contractual'] ?? 'VIGENTE')),
                    'tipo_contrato' => trim($row['tipo_contrato'] ?? ''),
                    'contrato_inicio' => $contratoInicio,
                    'contrato_fin' => $contratoFin,
                    'bono_regular' => $bonoRegular,
                    'tiene_asignacion_familiar' => $tieneAsigFam,
                    'val_asig_familiar' => $valAsigFam,
                    'numero_hijos' => intval($row['numero_hijos'] ?? 0),
                    'sistema_pension_id' => $pensionId,
                    'cuspp' => trim($row['cuspp'] ?? ''),
                    'essalud_vida' => $essaludVida,
                    'val_essalud_vida' => $essaludVida ? 5.00 : 0,
                    'banco' => trim($row['banco'] ?? ''),
                    'cuenta_bancaria' => trim($row['cuenta_bancaria'] ?? ''),
                    'cci' => trim($row['cci'] ?? ''),
                ]);

                $this->parent->importados++;
            } catch (\Exception $e) {
                $this->parent->errores[] = "Fila {$fila} ({$apellidos}, {$nombres}): Error al crear - " . $e->getMessage();
            }
        }
    }

    private function parseFecha($value): ?string
    {
        if (empty($value)) return null;

        // Si es numérico (Excel serial date)
        if (is_numeric($value)) {
            $timestamp = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($value);
            return $timestamp->format('Y-m-d');
        }

        // Si es string de fecha
        $value = trim($value);
        
        // Intentar varios formatos
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y/m/d'] as $format) {
            $date = \DateTime::createFromFormat($format, $value);
            if ($date && $date->format($format) === $value) {
                return $date->format('Y-m-d');
            }
        }

        return null;
    }
}
