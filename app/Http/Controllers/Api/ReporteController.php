<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Empleado;
use App\Models\Planilla;
use App\Models\PlanillaDetalle;
use App\Models\Asistencia;
use App\Services\TareoService;
use App\Services\PlanillaService;
use Illuminate\Http\JsonResponse;

class ReporteController extends Controller
{
    // Inyección de dependencias en vez de app() (más rápido y testeable)
    public function __construct(
        protected TareoService $tareoService,
        protected PlanillaService $planillaService
    ) {}

    /**
     * Obtener planilla con relaciones (método compartido, evita query triplicada)
     */
    private function obtenerPlanillaConDetalles(int $mes, int $anio, array $relaciones = ['detalles.empleado.cargo', 'detalles.empleado.area']): ?Planilla
    {
        return Planilla::with($relaciones)
            ->where('mes', $mes)
            ->where('anio', $anio)
            ->first();
    }

    /**
     * Exportar tareo a Excel (datos JSON para frontend)
     */
    public function exportarTareo(int $mes, int $anio): JsonResponse
    {
        $data = $this->tareoService->obtenerTareoMes($mes, $anio);
        return response()->json($data);
    }

    /**
     * Exportar planilla (datos JSON)
     */
    public function exportarPlanilla(int $mes, int $anio): JsonResponse
    {
        $planilla = $this->obtenerPlanillaConDetalles($mes, $anio);

        if (!$planilla) {
            return response()->json(['message' => 'Planilla no encontrada.'], 404);
        }

        return response()->json($planilla);
    }

    /**
     * Boleta PDF (datos JSON para generación en frontend)
     */
    public function boletaPDF(int $empleado_id, int $mes, int $anio): JsonResponse
    {
        try {
            $boleta = $this->planillaService->generarBoleta($empleado_id, $mes, $anio);
            return response()->json($boleta);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        }
    }

    /**
     * Planilla PDF (datos para generar)
     */
    public function planillaPDF(int $mes, int $anio): JsonResponse
    {
        $planilla = $this->obtenerPlanillaConDetalles($mes, $anio, ['detalles.empleado']);

        if (!$planilla) {
            return response()->json(['message' => 'Planilla no encontrada.'], 404);
        }

        return response()->json($planilla);
    }

    /**
     * Reporte de cesados del mes
     */
    public function reporteCesados(int $mes, int $anio): JsonResponse
    {
        $cesados = Empleado::with(['cargo', 'area'])
            ->where('situacion_contractual', 'CESADO')
            ->whereYear('fecha_cese', $anio)
            ->whereMonth('fecha_cese', $mes)
            ->get();

        return response()->json($cesados);
    }

    /**
     * Exportar formato PLAME
     */
    public function exportarPLAME(int $mes, int $anio): JsonResponse
    {
        $planilla = $this->obtenerPlanillaConDetalles($mes, $anio, ['detalles.empleado']);

        if (!$planilla) {
            return response()->json(['message' => 'Planilla no encontrada.'], 404);
        }

        // Datos formateados para PLAME
        $plame = $planilla->detalles->map(function ($detalle) {
            $apellidos = explode(' ', $detalle->empleado->apellidos);
            return [
                'tipo_doc' => '01', // DNI
                'num_doc' => $detalle->empleado->dni,
                'apellido_paterno' => $apellidos[0] ?? '',
                'apellido_materno' => $apellidos[1] ?? '',
                'nombres' => $detalle->empleado->nombres,
                'dias_trabajados' => $detalle->dias_trabajados,
                'dias_no_trabajados' => $detalle->faltas + $detalle->suspensiones,
                'horas_ordinarias' => $detalle->total_horas,
                'remuneracion' => $detalle->remuneracion_basica,
                'essalud' => $detalle->essalud,
                'onp' => $detalle->descuento_onp,
                'renta_5ta' => 0,
            ];
        });

        return response()->json([
            'periodo' => sprintf('%04d%02d', $anio, $mes),
            'registros' => $plame,
        ]);
    }
}
