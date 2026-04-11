<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Asistencia;
use App\Models\Empleado;
use App\Models\EmpleadoExtra;
use App\Models\Periodo;
use App\Models\VacacionesGoce;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Carbon\Carbon;

class VacacionesController extends Controller
{
    /**
     * Resumen de vacaciones de todos los empleados vigentes.
     * Calcula: antigüedad, derecho vacacional, días gozados, saldo.
     */
    public function resumen(Request $request): JsonResponse
    {
        $anio = $request->query('anio', now()->year);

        // Empleados vigentes + cesados en el año consultado
        $empleados = Empleado::with(['cargo', 'area'])
            ->where(function ($q) use ($anio) {
                $q->where('situacion_contractual', 'VIGENTE')
                  ->orWhere(function ($q2) use ($anio) {
                      $q2->where('situacion_contractual', 'CESADO')
                         ->whereYear('fecha_cese', '>=', $anio);
                  });
            })
            ->orderBy('apellidos')
            ->orderBy('nombres')
            ->get();

        $fechaCorte = Carbon::create($anio, 12, 31);
        $hoy = Carbon::today();
        $corte = $fechaCorte->lt($hoy) ? $fechaCorte : $hoy;

        // IDs de periodos del año consultado
        $periodoIds = Periodo::where('anio', $anio)->pluck('id')->toArray();

        // Días V gozados por empleado en el año (de empleado_extras)
        $diasGozadosPorEmpleado = [];
        if (!empty($periodoIds)) {
            $diasGozadosPorEmpleado = EmpleadoExtra::whereIn('periodo_id', $periodoIds)
                ->whereIn('empleado_id', $empleados->pluck('id'))
                ->selectRaw('empleado_id, SUM(COALESCE(v, 0)) as total_v')
                ->groupBy('empleado_id')
                ->pluck('total_v', 'empleado_id')
                ->toArray();
        }

        // Días V gozados históricos TOTALES (todos los años)
        $diasGozadosTotales = EmpleadoExtra::whereIn('empleado_id', $empleados->pluck('id'))
            ->selectRaw('empleado_id, SUM(COALESCE(v, 0)) as total_v')
            ->groupBy('empleado_id')
            ->pluck('total_v', 'empleado_id')
            ->toArray();

        // Desglose mensual del año consultado: días V por cada mes (de tareo)
        $desgloseMensual = [];
        if (!empty($periodoIds)) {
            $desglose = EmpleadoExtra::whereIn('periodo_id', $periodoIds)
                ->whereIn('empleado_id', $empleados->pluck('id'))
                ->join('periodos', 'empleado_extras.periodo_id', '=', 'periodos.id')
                ->selectRaw('empleado_extras.empleado_id, periodos.mes, COALESCE(empleado_extras.v, 0) as dias_v')
                ->get();
            
            foreach ($desglose as $row) {
                $desgloseMensual[$row->empleado_id][$row->mes] = (int) $row->dias_v;
            }
        }

        // ─── Agregar datos de vacaciones_goce al desglose, gozados año y totales ───
        $empleadoIds = $empleados->pluck('id');

        // Goce del año consultado: desglose por mes
        $goceAnio = VacacionesGoce::whereIn('empleado_id', $empleadoIds)
            ->where(function ($q) use ($anio) {
                $q->whereYear('fecha_inicio', $anio)
                  ->orWhereYear('fecha_fin', $anio);
            })
            ->get();

        $goceDesglose = [];   // [empleado_id][mes] = dias
        $gocePorAnio  = [];   // [empleado_id] = total dias en el año
        foreach ($goceAnio as $reg) {
            $fi  = Carbon::parse($reg->fecha_inicio);
            $ff  = Carbon::parse($reg->fecha_fin);
            $dias = (int) $reg->dias;
            // Si cae completo en un solo mes del año consultado
            if ($fi->year == $anio && $ff->year == $anio && $fi->month == $ff->month) {
                $goceDesglose[$reg->empleado_id][$fi->month] = ($goceDesglose[$reg->empleado_id][$fi->month] ?? 0) + $dias;
                $gocePorAnio[$reg->empleado_id] = ($gocePorAnio[$reg->empleado_id] ?? 0) + $dias;
            } else {
                // Repartir proporcionalmente entre los meses que caen en el año
                $totalCal = max(1, $fi->diffInDays($ff) + 1);
                $remaining = $dias;
                $current = $fi->copy();
                while ($current->lte($ff) && $remaining > 0) {
                    if ($current->year == $anio) {
                        $eom = $current->copy()->endOfMonth();
                        $pe  = $ff->lt($eom) ? $ff : $eom;
                        $calInMonth = max(1, $current->diffInDays($pe) + 1);
                        $isLast = $pe->gte($ff);
                        $d = $isLast ? $remaining : max(1, min((int) round(($calInMonth / $totalCal) * $dias), $remaining - 1));
                        $goceDesglose[$reg->empleado_id][$current->month] = ($goceDesglose[$reg->empleado_id][$current->month] ?? 0) + $d;
                        $gocePorAnio[$reg->empleado_id] = ($gocePorAnio[$reg->empleado_id] ?? 0) + $d;
                        $remaining -= $d;
                    }
                    $current = $current->copy()->addMonth()->startOfMonth();
                }
            }
        }

        // Goce TOTAL histórico por empleado
        $goceTotales = VacacionesGoce::whereIn('empleado_id', $empleadoIds)
            ->selectRaw('empleado_id, SUM(dias) as total_dias')
            ->groupBy('empleado_id')
            ->pluck('total_dias', 'empleado_id')
            ->toArray();

        // Fusionar desglose tareo + goce
        foreach ($goceDesglose as $empId => $meses) {
            foreach ($meses as $mes => $dias) {
                $desgloseMensual[$empId][$mes] = ($desgloseMensual[$empId][$mes] ?? 0) + $dias;
            }
        }

        $resultado = [];
        foreach ($empleados as $emp) {
            $fechaIngreso = $emp->fecha_ingreso ? Carbon::parse($emp->fecha_ingreso) : null;
            
            if (!$fechaIngreso) {
                continue; // Sin fecha de ingreso no se puede calcular
            }

            // CORRECCIÓN: Si el empleado está CESADO, calcular hasta su fecha de cese, no hasta hoy
            $fechaCalculoAntiguedad = $corte; // Por defecto usar fecha de corte general (hoy o fin de año)
            if ($emp->situacion_contractual === 'CESADO' && $emp->fecha_cese) {
                $fechaCalculoAntiguedad = Carbon::parse($emp->fecha_cese);
            }

            // Antigüedad en años y meses
            $diff = $fechaIngreso->diff($fechaCalculoAntiguedad);
            $aniosAntiguedad = $diff->y;
            $mesesAntiguedad = $diff->m;
            $diasAntiguedad = $diff->d;

            // Antigüedad total en meses (para cálculo proporcional)
            $mesesTotales = ($aniosAntiguedad * 12) + $mesesAntiguedad;

            // Derecho vacacional: 30 días por año completo
            // + proporcional por meses/días del año en curso
            $derechoTotal = ($aniosAntiguedad * 30) + round(($mesesAntiguedad * 30 / 12) + ($diasAntiguedad * 30 / 365), 1);

            // Días gozados totales (histórico) y del año — tareo + vacaciones_goce
            $gozadosTotales = (int) ($diasGozadosTotales[$emp->id] ?? 0) + (int) ($goceTotales[$emp->id] ?? 0);
            $gozadosAnio = (int) ($diasGozadosPorEmpleado[$emp->id] ?? 0) + (int) ($gocePorAnio[$emp->id] ?? 0);

            // Saldo = Derecho total - Gozados totales
            $saldo = round($derechoTotal - $gozadosTotales, 1);

            // Desglose mensual
            $mensual = $desgloseMensual[$emp->id] ?? [];

            $resultado[] = [
                'empleado_id' => $emp->id,
                'codigo' => $emp->codigo_trabajador,
                'apellidos' => $emp->apellidos,
                'nombres' => $emp->nombres,
                'dni' => $emp->dni,
                'cargo' => $emp->cargo->nombre ?? '-',
                'area' => $emp->area->nombre ?? '-',
                'unidad' => $emp->unidad ?? '-',
                'fecha_ingreso' => $emp->fecha_ingreso?->format('Y-m-d'),
                'fecha_cese' => $emp->fecha_cese?->format('Y-m-d'),
                'situacion' => $emp->situacion_contractual,
                'sueldo_base' => (float) $emp->sueldo_base,
                'antiguedad_anios' => $aniosAntiguedad,
                'antiguedad_meses' => $mesesAntiguedad,
                'antiguedad_dias' => $diasAntiguedad,
                'antiguedad_texto' => "{$aniosAntiguedad}a {$mesesAntiguedad}m {$diasAntiguedad}d",
                'derecho_total' => $derechoTotal,
                'gozados_totales' => $gozadosTotales,
                'gozados_anio' => $gozadosAnio,
                'saldo' => $saldo,
                'jornal_diario' => round((float) $emp->sueldo_base / 30, 2),
                'monto_saldo' => round(((float) $emp->sueldo_base / 30) * max(0, $saldo), 2),
                'desglose_mensual' => $mensual,
            ];
        }

        // Totales para el resumen
        $totalDerecho = array_sum(array_column($resultado, 'derecho_total'));
        $totalGozados = array_sum(array_column($resultado, 'gozados_totales'));
        $totalSaldo = array_sum(array_column($resultado, 'saldo'));
        $totalMontoSaldo = array_sum(array_column($resultado, 'monto_saldo'));

        return response()->json([
            'anio' => (int) $anio,
            'fecha_corte' => $corte->format('Y-m-d'),
            'empleados' => $resultado,
            'totales' => [
                'total_empleados' => count($resultado),
                'total_derecho' => round($totalDerecho, 1),
                'total_gozados' => $totalGozados,
                'total_saldo' => round($totalSaldo, 1),
                'total_monto_saldo' => round($totalMontoSaldo, 2),
            ],
        ]);
    }

    /**
     * Detalle de vacaciones de un empleado específico (historial por año con fechas exactas).
     */
    public function detalleEmpleado(int $empleadoId): JsonResponse
    {
        $empleado = Empleado::with(['cargo', 'area'])->findOrFail($empleadoId);
        $fechaIngreso = $empleado->fecha_ingreso ? Carbon::parse($empleado->fecha_ingreso) : null;

        if (!$fechaIngreso) {
            return response()->json(['message' => 'Empleado sin fecha de ingreso'], 422);
        }

        $anioIngreso = $fechaIngreso->year;
        $anioActual = now()->year;

        // ── Fuente 1: tareo (EmpleadoExtra.v) ──────────────────────────────
        $extras = EmpleadoExtra::where('empleado_id', $empleadoId)
            ->join('periodos', 'empleado_extras.periodo_id', '=', 'periodos.id')
            ->selectRaw('periodos.anio, periodos.mes, COALESCE(empleado_extras.v, 0) as dias_v')
            ->orderBy('periodos.anio')
            ->orderBy('periodos.mes')
            ->get();

        // Fechas exactas de tareo (asistencia tipo V)
        $fechasVacaciones = Asistencia::where('empleado_id', $empleadoId)
            ->where('tipo_registro', 'V')
            ->orderBy('fecha')
            ->pluck('fecha')
            ->map(fn($f) => Carbon::parse($f)->format('Y-m-d'))
            ->toArray();

        $fechasPorAnioMes = [];
        foreach ($fechasVacaciones as $fecha) {
            $c = Carbon::parse($fecha);
            $fechasPorAnioMes[$c->year][$c->month][] = $fecha;
        }

        // ── Fuente 2: vacaciones_goce (registros manuales) ─────────────────
        $goceRegistros = VacacionesGoce::where('empleado_id', $empleadoId)
            ->orderBy('fecha_inicio')
            ->get();

        // Construir [anio][mes] => dias  desde vacaciones_goce
        $goceDesglose = [];   // [anio][mes] => dias
        $gocePorAnio  = [];   // [anio] => dias totales
        foreach ($goceRegistros as $reg) {
            $fi   = Carbon::parse($reg->fecha_inicio);
            $ff   = Carbon::parse($reg->fecha_fin);
            $dias = (int) $reg->dias;
            if ($fi->year === $ff->year && $fi->month === $ff->month) {
                $goceDesglose[$fi->year][$fi->month] = ($goceDesglose[$fi->year][$fi->month] ?? 0) + $dias;
                $gocePorAnio[$fi->year] = ($gocePorAnio[$fi->year] ?? 0) + $dias;
            } else {
                $totalCal  = max(1, $fi->diffInDays($ff) + 1);
                $remaining = $dias;
                $current   = $fi->copy();
                while ($current->lte($ff) && $remaining > 0) {
                    $eom        = $current->copy()->endOfMonth();
                    $pe         = $ff->lt($eom) ? $ff : $eom;
                    $calInMonth = max(1, $current->diffInDays($pe) + 1);
                    $isLast     = $pe->gte($ff);
                    $d = $isLast ? $remaining
                                 : max(1, min((int) round(($calInMonth / $totalCal) * $dias), $remaining - 1));
                    $goceDesglose[$current->year][$current->month] = ($goceDesglose[$current->year][$current->month] ?? 0) + $d;
                    $gocePorAnio[$current->year] = ($gocePorAnio[$current->year] ?? 0) + $d;
                    $remaining -= $d;
                    $current = $current->copy()->addMonth()->startOfMonth();
                }
            }
        }

        // ── Construir historial combinado ───────────────────────────────────
        $historial = [];
        $acumuladoGozados = 0;

        for ($a = $anioIngreso; $a <= $anioActual; $a++) {
            $corte = $a < $anioActual
                ? Carbon::create($a, 12, 31)
                : Carbon::today();

            $diff        = $fechaIngreso->diff($corte);
            $derechoAcum = ($diff->y * 30) + round(($diff->m * 30 / 12) + ($diff->d * 30 / 365), 1);

            // Gozados del año: tareo + goce manual
            $gozadosTareo = $extras->where('anio', $a)->sum('dias_v');
            $gozadosGoce  = $gocePorAnio[$a] ?? 0;
            $gozadosAnio  = $gozadosTareo + $gozadosGoce;
            $acumuladoGozados += $gozadosAnio;

            // ── Desglose mensual: fusión tareo + goce ─────────────────────
            $mensualMap = []; // [mes] => ['dias'=>, 'fechas'=>]

            // Del tareo
            foreach ($extras->where('anio', $a) as $e) {
                if ($e->dias_v > 0) {
                    $mes = (int) $e->mes;
                    $mensualMap[$mes]['dias']   = ($mensualMap[$mes]['dias'] ?? 0) + (int) $e->dias_v;
                    $mensualMap[$mes]['fechas'] = array_merge($mensualMap[$mes]['fechas'] ?? [], $fechasPorAnioMes[$a][$mes] ?? []);
                }
            }
            // Fechas de asistencia sin extra registrado
            if (isset($fechasPorAnioMes[$a])) {
                foreach ($fechasPorAnioMes[$a] as $mes => $fechas) {
                    if (!isset($mensualMap[$mes]) && count($fechas) > 0) {
                        $mensualMap[$mes]['dias']   = count($fechas);
                        $mensualMap[$mes]['fechas'] = $fechas;
                    }
                }
            }
            // Del goce manual
            if (isset($goceDesglose[$a])) {
                foreach ($goceDesglose[$a] as $mes => $dias) {
                    $mensualMap[$mes]['dias']   = ($mensualMap[$mes]['dias'] ?? 0) + $dias;
                    $mensualMap[$mes]['fechas'] = $mensualMap[$mes]['fechas'] ?? [];
                    // Agregar etiqueta de origen manual si no hay fechas exactas
                    if (empty($mensualMap[$mes]['fechas'])) {
                        $mensualMap[$mes]['manual'] = true;
                    }
                }
            }

            ksort($mensualMap);
            $mensual = [];
            foreach ($mensualMap as $mes => $info) {
                $mensual[] = [
                    'mes'    => $mes,
                    'dias'   => $info['dias'],
                    'fechas' => $info['fechas'] ?? [],
                    'manual' => $info['manual'] ?? false,
                ];
            }

            $historial[] = [
                'anio'              => $a,
                'derecho_acumulado' => $derechoAcum,
                'gozados_anio'      => $gozadosAnio,
                'gozados_acumulado' => $acumuladoGozados,
                'saldo'             => round($derechoAcum - $acumuladoGozados, 1),
                'desglose_mensual'  => $mensual,
                'fechas_anio'       => collect($fechasPorAnioMes[$a] ?? [])->flatten()->sort()->values()->toArray(),
            ];
        }

        return response()->json([
            'empleado' => [
                'id'             => $empleado->id,
                'codigo'         => $empleado->codigo_trabajador,
                'nombre_completo'=> $empleado->nombre_completo,
                'fecha_ingreso'  => $empleado->fecha_ingreso?->format('Y-m-d'),
                'fecha_cese'     => $empleado->fecha_cese?->format('Y-m-d'),
                'situacion'      => $empleado->situacion_contractual,
                'sueldo_base'    => (float) $empleado->sueldo_base,
                'cargo'          => $empleado->cargo->nombre ?? '-',
                'area'           => $empleado->area->nombre ?? '-',
            ],
            'historial' => $historial,
        ]);
    }

    // ═══════════════════════════════════════════════
    //  CALENDARIO HISTÓRICO — VACACIONES GOCE
    // ═══════════════════════════════════════════════

    /**
     * Retorna todos los empleados + todos los registros de VacacionesGoce para el rango de años.
     * El frontend construye el grid año×mes.
     */
    public function registrosTodos(Request $request): JsonResponse
    {
        $anioInicio = (int) $request->query('anio_inicio', now()->year - 3);
        $anioFin    = (int) $request->query('anio_fin',    now()->year);

        $empleados = Empleado::with(['cargo'])
            ->where(function ($q) use ($anioInicio) {
                $q->where('situacion_contractual', '!=', 'CESADO')
                  ->orWhere(function ($q2) use ($anioInicio) {
                      $q2->where('situacion_contractual', 'CESADO')
                         ->whereYear('fecha_cese', '>=', $anioInicio);
                  });
            })
            ->orderBy('apellidos')
            ->orderBy('nombres')
            ->get();

        $empleadoIds = $empleados->pluck('id');

        $registros = VacacionesGoce::whereIn('empleado_id', $empleadoIds)
            ->whereYear('fecha_inicio', '>=', $anioInicio)
            ->whereYear('fecha_inicio', '<=', $anioFin)
            ->orderBy('fecha_inicio')
            ->get()
            ->map(fn ($r) => [
                'id'          => $r->id,
                'empleado_id' => $r->empleado_id,
                'fecha_inicio'=> $r->fecha_inicio->format('Y-m-d'),
                'fecha_fin'   => $r->fecha_fin->format('Y-m-d'),
                'dias'        => $r->dias,
                'descripcion' => $r->descripcion,
            ]);

        return response()->json([
            'anio_inicio' => $anioInicio,
            'anio_fin'    => $anioFin,
            'empleados'   => $empleados->map(fn ($e) => [
                'empleado_id'  => $e->id,
                'codigo'       => $e->codigo_trabajador,
                'apellidos'    => $e->apellidos,
                'nombres'      => $e->nombres,
                'dni'          => $e->dni,
                'cargo'        => $e->cargo?->nombre ?? '-',
                'fecha_ingreso'=> $e->fecha_ingreso?->format('Y-m-d'),
                'situacion'    => $e->situacion_contractual,
            ]),
            'registros' => $registros,
        ]);
    }

    /**
     * Registros de un empleado específico (todos sus años).
     */
    public function registrosEmpleado(int $empleadoId): JsonResponse
    {
        $registros = VacacionesGoce::where('empleado_id', $empleadoId)
            ->orderBy('fecha_inicio', 'desc')
            ->get()
            ->map(fn ($r) => [
                'id'          => $r->id,
                'empleado_id' => $r->empleado_id,
                'fecha_inicio'=> $r->fecha_inicio->format('Y-m-d'),
                'fecha_fin'   => $r->fecha_fin->format('Y-m-d'),
                'dias'        => $r->dias,
                'descripcion' => $r->descripcion,
            ]);

        return response()->json($registros);
    }

    /**
     * Crear registro de vacaciones gozadas.
     */
    public function storeRegistro(Request $request): JsonResponse
    {
        $request->validate([
            'empleado_id'  => 'required|exists:empleados,id',
            'fecha_inicio' => 'required|date',
            'fecha_fin'    => 'required|date|after_or_equal:fecha_inicio',
            'dias'         => 'required|integer|min:1|max:365',
            'descripcion'  => 'nullable|string|max:255',
        ]);

        $registro = VacacionesGoce::create([
            'empleado_id'    => $request->empleado_id,
            'fecha_inicio'   => $request->fecha_inicio,
            'fecha_fin'      => $request->fecha_fin,
            'dias'           => $request->dias,
            'descripcion'    => $request->descripcion,
            'registrado_por' => auth()->id(),
        ]);

        return response()->json([
            'id'          => $registro->id,
            'empleado_id' => $registro->empleado_id,
            'fecha_inicio'=> $registro->fecha_inicio->format('Y-m-d'),
            'fecha_fin'   => $registro->fecha_fin->format('Y-m-d'),
            'dias'        => $registro->dias,
            'descripcion' => $registro->descripcion,
        ], 201);
    }

    /**
     * Actualizar registro.
     */
    public function updateRegistro(Request $request, int $id): JsonResponse
    {
        $registro = VacacionesGoce::findOrFail($id);

        $request->validate([
            'fecha_inicio' => 'required|date',
            'fecha_fin'    => 'required|date|after_or_equal:fecha_inicio',
            'dias'         => 'required|integer|min:1|max:365',
            'descripcion'  => 'nullable|string|max:255',
        ]);

        $registro->update($request->only(['fecha_inicio', 'fecha_fin', 'dias', 'descripcion']));

        return response()->json([
            'id'          => $registro->id,
            'empleado_id' => $registro->empleado_id,
            'fecha_inicio'=> $registro->fecha_inicio->format('Y-m-d'),
            'fecha_fin'   => $registro->fecha_fin->format('Y-m-d'),
            'dias'        => $registro->dias,
            'descripcion' => $registro->descripcion,
        ]);
    }

    /**
     * Eliminar registro.
     */
    public function destroyRegistro(int $id): JsonResponse
    {
        $registro = VacacionesGoce::findOrFail($id);
        $registro->delete();
        return response()->json(['message' => 'Registro eliminado']);
    }
}
