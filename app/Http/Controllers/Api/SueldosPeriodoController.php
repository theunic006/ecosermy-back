<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Empleado;
use App\Models\EmpleadoSueldoPeriodo;
use App\Models\Periodo;
use App\Models\Planilla;
use App\Models\PlanillaDetalle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SueldosPeriodoController extends Controller
{
    /**
     * Listado de empleados con su sueldo_base por cada periodo (planilla).
     * GET /sueldos-periodo?anio=2026
     */
    public function index(Request $request): JsonResponse
    {
        $anio = $request->input('anio', now()->year);

        // Obtener planillas del año
        $planillas = Planilla::where('anio', $anio)
            ->orderBy('mes')
            ->get(['id', 'mes', 'anio', 'estado']);

        // Obtener todos los empleados activos con datos básicos
        $user = $request->user();
        $query = Empleado::activos()
            ->select('id', 'dni', 'apellidos', 'nombres', 'area_id', 'cargo_id', 'sueldo_base', 'unidad')
            ->with(['area:id,nombre', 'cargo:id,nombre']);

        // Filtrar por unidad si el usuario tiene restricción de unidades
        if ($user && $user->unidad && count($user->unidad) > 0) {
            $query->whereIn('unidad', $user->unidad);
        }

        $empleados = $query->orderBy('apellidos')->orderBy('nombres')->get();

        // Obtener sueldos de planilla_detalles para el año
        $planillaIds = $planillas->pluck('id');
        $detalles = PlanillaDetalle::whereIn('planilla_id', $planillaIds)
            ->select('id', 'planilla_id', 'empleado_id', 'sueldo_base')
            ->get()
            ->groupBy('empleado_id');

        // Armar respuesta
        $data = $empleados->map(function ($emp) use ($planillas, $detalles) {
            $sueldos = [];
            foreach ($planillas as $pl) {
                $detalle = isset($detalles[$emp->id])
                    ? $detalles[$emp->id]->firstWhere('planilla_id', $pl->id)
                    : null;
                $sueldos[] = [
                    'planilla_id' => $pl->id,
                    'detalle_id'  => $detalle?->id,
                    'mes'         => $pl->mes,
                    'anio'        => $pl->anio,
                    'estado'      => $pl->estado,
                    'sueldo_base' => $detalle?->sueldo_base ?? null,
                ];
            }

            return [
                'empleado_id'      => $emp->id,
                'dni'              => $emp->dni,
                'nombre_completo'  => trim($emp->apellidos . ' ' . $emp->nombres),
                'area'             => $emp->area?->nombre ?? '-',
                'cargo'            => $emp->cargo?->nombre ?? '-',
                'unidad'           => $emp->unidad,
                'sueldo_actual'    => $emp->sueldo_base,
                'sueldos'          => $sueldos,
            ];
        });

        return response()->json([
            'planillas' => $planillas,
            'empleados' => $data,
        ]);
    }

    /**
     * Actualizar sueldo_base de un empleado en un periodo específico.
     * PUT /sueldos-periodo/{detalleId}
     */
    public function update(Request $request, int $detalleId): JsonResponse
    {
        $request->validate([
            'sueldo_base' => 'required|numeric|min:0',
        ]);

        $detalle = PlanillaDetalle::findOrFail($detalleId);
        $planilla = Planilla::findOrFail($detalle->planilla_id);

        // No permitir editar planillas APROBADO o PAGADO
        if (in_array($planilla->estado, ['PAGADO'])) {
            return response()->json([
                'message' => 'No se puede modificar el sueldo de una planilla en estado ' . $planilla->estado
            ], 422);
        }

        $nuevoSueldo = (float) $request->input('sueldo_base');
        $sueldoAnterior = (float) $detalle->sueldo_base;

        if ($sueldoAnterior == $nuevoSueldo) {
            return response()->json(['message' => 'El sueldo no ha cambiado', 'detalle' => $detalle]);
        }

        DB::beginTransaction();
        try {
            // Recalcular remuneración básica proporcionalmente
            if ($sueldoAnterior > 0) {
                $factor = $nuevoSueldo / $sueldoAnterior;
                $nuevaRemBasica = round($detalle->remuneracion_basica * $factor, 2);
                $difRemBasica = $nuevaRemBasica - $detalle->remuneracion_basica;
                $nuevaRemComputable = round($detalle->remuneracion_computable * $factor, 2);

                $detalle->update([
                    'sueldo_base'             => $nuevoSueldo,
                    'remuneracion_basica'     => $nuevaRemBasica,
                    'remuneracion_computable' => $nuevaRemComputable,
                    'total_ingresos'          => round($detalle->total_ingresos + $difRemBasica, 2),
                    'neto_pagar'              => round($detalle->neto_pagar + $difRemBasica, 2),
                    'monto_neto_depositar'    => round($detalle->monto_neto_depositar + $difRemBasica, 2),
                ]);
            } else {
                $detalle->update(['sueldo_base' => $nuevoSueldo]);
            }

            // Recalcular totales de la planilla
            $planilla->update([
                'total_ingresos'   => PlanillaDetalle::where('planilla_id', $planilla->id)->sum('total_ingresos'),
                'total_descuentos' => PlanillaDetalle::where('planilla_id', $planilla->id)->sum('total_descuentos'),
                'total_aportes'    => PlanillaDetalle::where('planilla_id', $planilla->id)->sum('total_aportes'),
                'total_neto'       => PlanillaDetalle::where('planilla_id', $planilla->id)->sum('neto_pagar'),
            ]);

            // Sincronizar empleado_sueldo_periodo (tabla fuente del Tareo)
            $periodo = Periodo::where('mes', $planilla->mes)->where('anio', $planilla->anio)->first();
            if ($periodo) {
                EmpleadoSueldoPeriodo::updateOrCreate(
                    ['empleado_id' => $detalle->empleado_id, 'periodo_id' => $periodo->id],
                    ['sueldo_base' => $nuevoSueldo]
                );
            }

            DB::commit();

            return response()->json([
                'message'          => 'Sueldo actualizado correctamente',
                'detalle_id'       => $detalle->id,
                'sueldo_anterior'  => $sueldoAnterior,
                'sueldo_nuevo'     => $nuevoSueldo,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Error al actualizar: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Actualización masiva de sueldo_base para un empleado en múltiples periodos.
     * PUT /sueldos-periodo/masivo
     */
    public function updateMasivo(Request $request): JsonResponse
    {
        $request->validate([
            'cambios'               => 'required|array|min:1',
            'cambios.*.detalle_id'  => 'required|integer|exists:planilla_detalles,id',
            'cambios.*.sueldo_base' => 'required|numeric|min:0',
        ]);

        $resultados = [];
        DB::beginTransaction();
        try {
            foreach ($request->input('cambios') as $cambio) {
                $detalle = PlanillaDetalle::findOrFail($cambio['detalle_id']);
                $planilla = Planilla::findOrFail($detalle->planilla_id);

                if (in_array($planilla->estado, ['PAGADO'])) {
                    $resultados[] = ['detalle_id' => $cambio['detalle_id'], 'status' => 'omitido', 'message' => 'Planilla PAGADO'];
                    continue;
                }

                $nuevoSueldo = (float) $cambio['sueldo_base'];
                $sueldoAnterior = (float) $detalle->sueldo_base;

                if ($sueldoAnterior == $nuevoSueldo) {
                    $resultados[] = ['detalle_id' => $cambio['detalle_id'], 'status' => 'sin_cambio'];
                    continue;
                }

                if ($sueldoAnterior > 0) {
                    $factor = $nuevoSueldo / $sueldoAnterior;
                    $nuevaRemBasica = round($detalle->remuneracion_basica * $factor, 2);
                    $difRemBasica = $nuevaRemBasica - $detalle->remuneracion_basica;
                    $nuevaRemComputable = round($detalle->remuneracion_computable * $factor, 2);

                    $detalle->update([
                        'sueldo_base'             => $nuevoSueldo,
                        'remuneracion_basica'     => $nuevaRemBasica,
                        'remuneracion_computable' => $nuevaRemComputable,
                        'total_ingresos'          => round($detalle->total_ingresos + $difRemBasica, 2),
                        'neto_pagar'              => round($detalle->neto_pagar + $difRemBasica, 2),
                        'monto_neto_depositar'    => round($detalle->monto_neto_depositar + $difRemBasica, 2),
                    ]);
                } else {
                    $detalle->update(['sueldo_base' => $nuevoSueldo]);
                }

                // Recalcular planilla
                $planilla->update([
                    'total_ingresos'   => PlanillaDetalle::where('planilla_id', $planilla->id)->sum('total_ingresos'),
                    'total_descuentos' => PlanillaDetalle::where('planilla_id', $planilla->id)->sum('total_descuentos'),
                    'total_aportes'    => PlanillaDetalle::where('planilla_id', $planilla->id)->sum('total_aportes'),
                    'total_neto'       => PlanillaDetalle::where('planilla_id', $planilla->id)->sum('neto_pagar'),
                ]);

                // Sincronizar empleado_sueldo_periodo (tabla fuente del Tareo)
                $periodo = Periodo::where('mes', $planilla->mes)->where('anio', $planilla->anio)->first();
                if ($periodo) {
                    EmpleadoSueldoPeriodo::updateOrCreate(
                        ['empleado_id' => $detalle->empleado_id, 'periodo_id' => $periodo->id],
                        ['sueldo_base' => $nuevoSueldo]
                    );
                }

                $resultados[] = ['detalle_id' => $cambio['detalle_id'], 'status' => 'actualizado', 'sueldo_anterior' => $sueldoAnterior, 'sueldo_nuevo' => $nuevoSueldo];
            }

            DB::commit();
            return response()->json(['message' => 'Actualización masiva completada', 'resultados' => $resultados]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
        }
    }
}
