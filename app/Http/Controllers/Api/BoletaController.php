<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Empleado;
use App\Models\EmpleadoExtra;
use App\Models\Periodo;
use App\Models\Planilla;
use App\Models\PlanillaDetalle;
use App\Services\BoletaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class BoletaController extends Controller
{
    public function __construct(protected BoletaService $boletaService) {}

    /**
     * PÚBLICO: Empleado consulta su boleta con código + DNI
     */
    public function boletaPublica(Request $request): JsonResponse
    {
        $request->validate([
            'codigo' => 'required|string',
            'dni'    => 'required|string',
            'mes'    => 'required|integer|between:1,12',
            'anio'   => 'required|integer|min:2020',
        ]);

        $empleado = Empleado::where('codigo_trabajador', strtoupper(trim($request->codigo)))
            ->where('dni', trim($request->dni))
            ->first();

        if (!$empleado) {
            return response()->json([
                'message' => 'No se encontró ningún empleado con ese código y DNI.',
            ], 404);
        }

        try {
            $boleta = $this->boletaService->generarBoleta(
                $empleado->id,
                (int) $request->mes,
                (int) $request->anio
            );
            return response()->json($boleta);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'No se encontró boleta para el período indicado. Verifique que la planilla haya sido procesada.',
            ], 404);
        }
    }

    /**
     * PÚBLICO: Obtener meses disponibles de boletas para un trabajador (año en curso)
     * Seguridad: honeypot (op.6), intentos fallidos por IP (op.2) → 5 fallos = bloqueo 10 min
     */
    public function visitanteMeses(Request $request): JsonResponse
    {
        // ── Opción 6: Honeypot — campo trampa para bots ─────────────────────
        if ($request->filled('website') || $request->filled('email_confirm')) {
            // Respuesta silenciosa falsa: el bot cree que falló normalmente
            return response()->json([
                'message' => 'No se encontró ningún empleado con ese código y DNI.',
            ], 404);
        }

        // ── Opción 2: Control de intentos fallidos por IP ───────────────────
        $ip           = $request->ip();
        $bloqueadoKey = 'visitante_bloqueado_' . md5($ip);
        $intentosKey  = 'visitante_intentos_'  . md5($ip);

        if (Cache::has($bloqueadoKey)) {
            $desbloqueoEn      = Cache::get($bloqueadoKey);
            $segundosRestantes = max(0, $desbloqueoEn - now()->timestamp);
            return response()->json([
                'message'            => 'Demasiados intentos fallidos. Acceso bloqueado temporalmente.',
                'bloqueado'          => true,
                'segundos_restantes' => $segundosRestantes,
            ], 429);
        }

        $request->validate([
            'codigo' => 'required|string',
            'dni'    => 'required|string',
        ]);

        $empleado = Empleado::with('cargo')
            ->where('codigo_trabajador', strtoupper(trim($request->codigo)))
            ->where('dni', trim($request->dni))
            ->first();

        if (!$empleado) {
            // Registrar intento fallido
            $intentos = Cache::get($intentosKey, 0) + 1;
            Cache::put($intentosKey, $intentos, now()->addMinutes(10));

            if ($intentos >= 5) {
                $desbloqueoEn = now()->addMinutes(10)->timestamp;
                Cache::put($bloqueadoKey, $desbloqueoEn, now()->addMinutes(10));
                Cache::forget($intentosKey);
                return response()->json([
                    'message'            => 'Demasiados intentos fallidos. Acceso bloqueado por 10 minutos.',
                    'bloqueado'          => true,
                    'segundos_restantes' => 600,
                ], 429);
            }

            return response()->json([
                'message'            => 'No se encontró ningún empleado con ese código y DNI.',
                'intentos_restantes' => 5 - $intentos,
            ], 404);
        }

        // Éxito → limpiar intentos acumulados
        Cache::forget($intentosKey);

        $anio      = now()->year;
        $mesActual = now()->month;

        $planillas = Planilla::where('anio', $anio)
            ->whereBetween('mes', [1, $mesActual])
            ->orderBy('mes')
            ->get();

        $mesesConPlanilla = $planillas->pluck('id', 'mes');

        $meses = [];
        for ($m = 1; $m <= $mesActual; $m++) {
            $disponible = false;
            if ($mesesConPlanilla->has($m)) {
                $disponible = PlanillaDetalle::where('planilla_id', $mesesConPlanilla[$m])
                    ->where('empleado_id', $empleado->id)
                    ->exists();
            }
            $meses[] = ['mes' => $m, 'disponible' => $disponible];
        }

        $totalDisponibles = collect($meses)->where('disponible', true)->count();

        return response()->json([
            'empleado' => [
                'apellidos' => $empleado->apellidos,
                'nombres'   => $empleado->nombres,
                'codigo'    => $empleado->codigo_trabajador,
                'dni'       => $empleado->dni,
                'cargo'     => optional($empleado->cargo)->nombre ?? '',
                'unidad'    => $empleado->unidad ?? '',
            ],
            'anio'              => $anio,
            'meses'             => $meses,
            'total_disponibles' => $totalDisponibles,
        ]);
    }

    /**
     * ADMIN: Listar empleados con estado de boleta para el período
     */
    public function listar(int $mes, int $anio): JsonResponse
    {
        $planilla = Planilla::where('mes', $mes)->where('anio', $anio)->first();

        // Cargar todos los empleados vigentes + los cesados del período
        $empleados = Empleado::with(['cargo', 'area', 'sistemaPension'])
            ->where(function ($q) use ($mes, $anio) {
                $q->where('situacion_contractual', '!=', 'CESADO')
                  ->orWhere(function ($q2) use ($mes, $anio) {
                      // Cesados en el mismo mes/año → igual tienen boleta
                      $q2->where('situacion_contractual', 'CESADO')
                         ->whereYear('fecha_cese', $anio)
                         ->whereMonth('fecha_cese', $mes);
                  });
            })
            ->orderBy('apellidos')
            ->orderBy('nombres')
            ->get();

        $detallesMap = [];
        if ($planilla) {
            $detalles = PlanillaDetalle::where('planilla_id', $planilla->id)
                ->get(['id', 'empleado_id', 'sueldo_base', 'neto_pagar', 'total_ingresos', 'total_descuentos', 'remuneracion_basica', 'dias_trabajados'])
                ->keyBy('empleado_id');
            $detallesMap = $detalles->toArray();
        }

        // Cargar datos de tareo (EmpleadoExtra) para el período
        $extrasMap = [];
        $periodo = Periodo::where('mes', $mes)->where('anio', $anio)->first();
        if ($periodo) {
            $empleadoIds = $empleados->pluck('id')->toArray();
            $extrasMap = EmpleadoExtra::where('periodo_id', $periodo->id)
                ->whereIn('empleado_id', $empleadoIds)
                ->get()
                ->keyBy('empleado_id')
                ->toArray();
        }

        $resultado = $empleados->map(function ($emp) use ($planilla, $detallesMap, $extrasMap) {
            $detalle = $detallesMap[$emp->id] ?? null;
            $extra   = $extrasMap[$emp->id] ?? null;
            return [
                'id'                  => $emp->id,
                'codigo_trabajador'   => $emp->codigo_trabajador,
                'apellidos'           => $emp->apellidos,
                'nombres'             => $emp->nombres,
                'nombre_completo'     => $emp->nombre_completo,
                'dni'                 => $emp->dni,
                'cargo'               => $emp->cargo?->nombre ?? '',
                'area'                => $emp->area?->nombre ?? '',
                'unidad'              => $emp->unidad ?? '',
                'sueldo_base'         => $detalle['sueldo_base'] ?? $emp->sueldo_base,
                'situacion'           => $emp->situacion_contractual,
                'sistema_pensiones'   => $emp->sistemaPension?->nombre ?? '',
                'tiene_boleta'        => $detalle !== null,
                'detalle_id'          => $detalle['id'] ?? null,
                'neto_pagar'          => $detalle['neto_pagar'] ?? 0,
                'total_ingresos'      => $detalle['total_ingresos'] ?? 0,
                'total_descuentos'    => $detalle['total_descuentos'] ?? 0,
                'dias_trabajados'     => $detalle['dias_trabajados'] ?? 0,
                // Conteos por tipo de registro (del tareo)
                'tareo_resumen' => $extra ? [
                    'td'        => $extra['td']        ?? 0,
                    'tn'        => $extra['tn']        ?? 0,
                    'medio_dia' => $extra['medio_dia'] ?? 0,
                    'dl'        => $extra['dl']        ?? 0,
                    'ls'        => $extra['ls']        ?? 0,
                    'dm'        => $extra['dm']        ?? 0,
                    'v'         => $extra['v']         ?? 0,
                    'lfa'       => $extra['lfa']       ?? 0,
                    'lp'        => $extra['lp']        ?? 0,
                    'lm'        => $extra['lm']        ?? 0,
                    'lf'        => $extra['lf']        ?? 0,
                    'lt'        => $extra['lt']        ?? 0,
                    'tf'        => $extra['tf']        ?? 0,
                    'p'         => $extra['p']         ?? 0,
                    'r'         => $extra['r']         ?? 0,
                    'lsg'       => $extra['lsg']       ?? 0,
                    'f'         => $extra['f']         ?? 0,
                    'su'        => $extra['su']        ?? 0,
                ] : null,
                // Totales calculados del tareo
                'tareo_calculado' => $extra ? [
                    'dias'        => $extra['dias']        ?? null,
                    'redondeo'    => $extra['redondeo']    ?? null,
                    'd_extra'     => $extra['d_extra']     ?? null,
                    'dias_no_trab'=> $extra['dias_no_trab']?? null,
                    'd_reducidos' => $extra['d_reducidos'] ?? null,
                    'total_dias'  => $extra['total_dias']  ?? null,
                ] : null,
            ];
        });

        return response()->json([
            'planilla'  => $planilla ? [
                'id'     => $planilla->id,
                'mes'    => $planilla->mes,
                'anio'   => $planilla->anio,
                'estado' => $planilla->estado,
            ] : null,
            'empleados' => $resultado,
        ]);
    }

    /**
     * ADMIN: Obtener boleta de un empleado específico para el período
     */
    public function obtener(int $empleado_id, int $mes, int $anio): JsonResponse
    {
        try {
            $boleta = $this->boletaService->generarBoleta($empleado_id, $mes, $anio);
            return response()->json($boleta);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        }
    }

    /**
     * ADMIN: Generar todas las boletas de un período (para exportación masiva)
     */
    public function masivo(int $mes, int $anio): JsonResponse
    {
        $planilla = Planilla::where('mes', $mes)->where('anio', $anio)->first();

        if (!$planilla) {
            return response()->json(['message' => 'No existe planilla calculada para este período.'], 404);
        }

        $detalles = PlanillaDetalle::where('planilla_id', $planilla->id)
            ->where('neto_pagar', '>', 0)
            ->pluck('empleado_id');

        $boletas = [];
        foreach ($detalles as $empleadoId) {
            try {
                $boletas[] = $this->boletaService->generarBoleta($empleadoId, $mes, $anio);
            } catch (\Exception $e) {
                // Saltar empleados sin boleta
            }
        }

        return response()->json($boletas);
    }
}
