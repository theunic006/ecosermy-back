<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Planilla;
use App\Models\PlanillaDetalle;
use App\Services\BoletaService;
use App\Services\PlanillaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlanillaController extends Controller
{
    protected PlanillaService $planillaService;
    protected BoletaService $boletaService;

    public function __construct(PlanillaService $planillaService, BoletaService $boletaService)
    {
        $this->planillaService = $planillaService;
        $this->boletaService = $boletaService;
    }

    /**
     * Listar todas las planillas
     */
    public function index(): JsonResponse
    {
        $planillas = Planilla::orderByDesc('anio')->orderByDesc('mes')->get();
        return response()->json($planillas);
    }

    /**
     * Calcular planilla del mes
     */
    public function calcular(Request $request): JsonResponse
    {
        $request->validate([
            'mes' => 'required|integer|between:1,12',
            'anio' => 'required|integer|min:2020',
        ]);

        try {
            $planilla = $this->planillaService->calcularPlanilla($request->mes, $request->anio);
            return response()->json($planilla->load('detalles.empleado'));
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Obtener planilla del mes
     */
    public function obtener(int $mes, int $anio): JsonResponse
    {
        $planilla = Planilla::with(['detalles.empleado.cargo', 'detalles.empleado.area'])
            ->delMes($mes, $anio)
            ->first();

        if (!$planilla) {
            return response()->json(['message' => 'No se encontró planilla para el período.'], 404);
        }

        return response()->json($planilla);
    }

    /**
     * Detalle de planilla
     */
    public function detalle(int $planilla_id): JsonResponse
    {
        $planilla = Planilla::findOrFail($planilla_id);
        $periodoId = $planilla->periodo_id;

        $planilla->load([
            'detalles.empleado.cargo',
            'detalles.empleado.area',
            'detalles.empleado.sistemaPension',
            'detalles.empleado.descuentosJudiciales' => function ($query) {
                $query->where('activo', true);
            },
            'detalles.empleado.adelantoDetalles' => function ($query) use ($periodoId) {
                $query->where('periodo_id', $periodoId);
            },
            'detalles.empleado.empleadoExtras' => function ($query) use ($periodoId) {
                $query->where('periodo_id', $periodoId);
            },
        ]);

        return response()->json($planilla);
    }

    /**
     * Generar boleta de pago por detalle_id
     */
    public function generarBoleta(int $detalle_id): JsonResponse
    {
        try {
            $detalle = PlanillaDetalle::with('planilla')->findOrFail($detalle_id);
            $boleta = $this->boletaService->generarBoleta(
                $detalle->empleado_id,
                $detalle->planilla->mes,
                $detalle->planilla->anio
            );
            return response()->json($boleta);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        }
    }

    /**
     * Ajustar detalle de planilla manualmente
     */
    public function ajustarDetalle(int $detalle_id, Request $request): JsonResponse
    {
        $detalle = PlanillaDetalle::findOrFail($detalle_id);

        $request->validate([
            'bonos' => 'nullable|numeric|min:0',
            'subsidios' => 'nullable|numeric|min:0',
            'otros_ingresos' => 'nullable|numeric|min:0',
            'adelantos' => 'nullable|numeric|min:0',
            'prestamos' => 'nullable|numeric|min:0',
            'judicial' => 'nullable|numeric|min:0',
            'otros_descuentos' => 'nullable|numeric|min:0',
            'observaciones' => 'nullable|string',
        ]);

        $detalle->update($request->all());

        // Recalcular totales
        $totalIngresos = $detalle->remuneracion_basica + $detalle->asignacion_familiar +
                         $detalle->monto_libres_trabajados + $detalle->bonos +
                         $detalle->subsidios + $detalle->otros_ingresos;

        $totalDescuentos = $detalle->descuento_onp + $detalle->descuento_afp_total +
                          $detalle->descuento_faltas + $detalle->descuento_permisos +
                          $detalle->descuento_suspensiones + $detalle->adelantos +
                          $detalle->prestamos + $detalle->judicial + $detalle->otros_descuentos;

        $netoPagar = $totalIngresos - $totalDescuentos;

        $detalle->update([
            'total_ingresos' => $totalIngresos,
            'total_descuentos' => $totalDescuentos,
            'neto_pagar' => max(0, $netoPagar),
        ]);

        return response()->json($detalle);
    }

    /**
     * Aprobar planilla
     */
    public function aprobar(Request $request): JsonResponse
    {
        $request->validate([
            'planilla_id' => 'required|exists:planillas,id',
        ]);

        $planilla = Planilla::findOrFail($request->planilla_id);
        $planilla->update([
            'estado' => 'APROBADO',
            'aprobado_por' => auth()->id(),
            'fecha_aprobacion' => now(),
        ]);

        return response()->json($planilla);
    }
}
