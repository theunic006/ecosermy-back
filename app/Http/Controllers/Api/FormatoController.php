<?php

namespace App\Http\Controllers\Api;

use App\Models\Empleado;
use App\Models\Planilla;
use App\Models\PlanillaDetalle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FormatoController
{
    /**
     * Formato AFP Net para declarar aportes
     * GET /api/formato/{mes}/{anio}
     */
    public function afpnet(int $mes, int $anio): JsonResponse
    {
        // Solo empleados AFP (excluir ONP)
        $empleados = Empleado::with(['sistemaPension'])
            ->whereHas('sistemaPension', function ($q) {
                $q->where('tipo', 'AFP');
            })
            ->where(function ($q) use ($mes, $anio) {
                $q->whereIn('situacion_contractual', ['VIGENTE', 'NUEVO', 'SUSPENDIDO'])
                  ->orWhere(function ($q2) use ($mes, $anio) {
                      $q2->where('situacion_contractual', 'CESADO')
                         ->whereMonth('fecha_cese', $mes)
                         ->whereYear('fecha_cese', $anio);
                  });
            })
            ->orderBy('apellidos')
            ->get();

        // Ordenar por grupo AFP: HABITAT → INTEGRA → PRIMA → PROFUTURO
        $afpOrder = ['HABITAT' => 0, 'HABITAD' => 0, 'INTEGRA' => 1, 'PRIMA' => 2, 'PROFUTURO' => 3];
        $empleados = $empleados->sortBy(function ($emp) use ($afpOrder) {
            $nombre = strtoupper($emp->sistemaPension->nombre ?? '');
            foreach ($afpOrder as $key => $order) {
                if (str_starts_with($nombre, $key)) return $order;
            }
            return 99;
        })->values();

        $empleadoIds = $empleados->pluck('id')->toArray();

        // 1. Cargar detalles de planilla aprobada del mes (única fuente)
        $planilla = Planilla::where('mes', $mes)->where('anio', $anio)->first();
        $planillaDetalles = collect();
        if ($planilla) {
            $planillaDetalles = PlanillaDetalle::where('planilla_id', $planilla->id)
                ->whereIn('empleado_id', $empleadoIds)
                ->get()
                ->keyBy('empleado_id');
        }

        $resultado = $empleados->values()->map(function ($emp, $idx) use ($planillaDetalles, $mes, $anio) {
            // Split apellidos con soporte de partículas compuestas (DE LA, DEL, etc.)
            [$apellidoPaterno, $apellidoMaterno] = $this->splitApellidos($emp->apellidos ?? '');

            // Remuneración asegurable: siempre desde la planilla calculada (remuneracion_computable - bono_regular)
            // Si no existe planilla para ese empleado en el mes → 0
            $detalle = $planillaDetalles->get($emp->id);
            $remAsegurable = $detalle
                ? (float)$detalle->remuneracion_computable - (float)($detalle->bono_regular ?? 0)
                : 0;

            // Inicio RL: S si fecha_ingreso es en este mes/año
            $inicioRL = 'N';
            if ($emp->fecha_ingreso) {
                if ($emp->fecha_ingreso->month == $mes && $emp->fecha_ingreso->year == $anio) {
                    $inicioRL = 'S';
                }
            }

            // Cese RL: S si fecha_cese es en este mes/año
            $ceseRL = 'N';
            if ($emp->fecha_cese) {
                if ($emp->fecha_cese->month == $mes && $emp->fecha_cese->year == $anio) {
                    $ceseRL = 'S';
                }
            }

            return [
                'secuencia'                     => $idx + 1,
                'cuspp'                         => $emp->cuspp ?? '',
                'tipo_documento'                => '0',
                'numero_documento'              => $emp->dni ?? '',
                'apellido_paterno'              => $apellidoPaterno,
                'apellido_materno'              => $apellidoMaterno,
                'nombres'                       => $emp->nombres ?? '',
                'relacion_laboral'              => 'S',
                'fecha_ingreso'                 => $emp->fecha_ingreso ? $emp->fecha_ingreso->format('d/m/Y') : '',
                'inicio_rl'                     => $inicioRL,
                'fecha_cese'                    => $emp->fecha_cese ? $emp->fecha_cese->format('d/m/Y') : '',
                'cese_rl'                       => $ceseRL,
                'excepcion_aportar'             => '',
                'rem_asegurable'                => number_format((float)($remAsegurable ?? 0), 2, '.', ''),
                'aporte_vol_afil_previsional'   => '0',
                'aporte_vol_afil_sin_previsional' => '0',
                'aporte_vol_empleador'          => '0',
                'tipo_trabajo'                  => 'N',
                'afp'                           => '',
                'nombre_afp'                    => $emp->sistemaPension->nombre ?? '',
            ];
        });

        return response()->json($resultado);
    }

    /**
     * Divide el campo apellidos en paterno y materno,
     * reconociendo partículas compuestas como "DE LA", "DE LOS", "DEL", etc.
     */
    private function splitApellidos(string $apellidos): array
    {
        $PARTICULAS_DOBLES  = ['DE LA', 'DE LOS', 'DE LAS', 'DE EL'];
        $PARTICULAS_SIMPLES = ['DE', 'DEL', 'DA', 'DI', 'VDA', 'VDA.', 'SAN', 'SANTA'];

        $palabrasOrig  = preg_split('/\s+/', trim($apellidos));
        $palabrasUpper = array_map('strtoupper', $palabrasOrig);
        $n             = count($palabrasOrig);

        if ($n <= 1) return [$apellidos, ''];
        if ($n == 2) return [$palabrasOrig[0], $palabrasOrig[1]];

        // Verificar partícula doble al inicio (ej. "DE LA")
        $dosIniciales = $palabrasUpper[0] . ' ' . $palabrasUpper[1];
        if (in_array($dosIniciales, $PARTICULAS_DOBLES) && $n >= 4) {
            // paterno = partícula doble + 1 palabra base = 3 palabras
            $paterno = implode(' ', array_slice($palabrasOrig, 0, 3));
            $materno = implode(' ', array_slice($palabrasOrig, 3));
        } elseif (in_array($palabrasUpper[0], $PARTICULAS_SIMPLES)) {
            // paterno = partícula simple + 1 palabra base = 2 palabras
            $paterno = implode(' ', array_slice($palabrasOrig, 0, 2));
            $materno = implode(' ', array_slice($palabrasOrig, 2));
        } else {
            // Caso normal: primera palabra es paterno
            $paterno = $palabrasOrig[0];
            $materno = implode(' ', array_slice($palabrasOrig, 1));
        }

        return [$paterno, $materno];
    }
}
