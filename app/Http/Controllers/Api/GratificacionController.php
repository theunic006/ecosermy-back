<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\GratificacionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Models\Gratificacion;

class GratificacionController extends Controller
{
    protected GratificacionService $gratificacionService;

    public function __construct(GratificacionService $gratificacionService)
    {
        $this->gratificacionService = $gratificacionService;
    }

    /**
     * Listar gratificaciones de un año
     */
    public function index(Request $request): JsonResponse
    {
        $anio = $request->get('anio', date('Y'));
        $tipo = $request->get('tipo'); // JULIO o DICIEMBRE

        $query = Gratificacion::with('empleado')
            ->where('anio', $anio)
            ->orderBy('empleado_id');

        if ($tipo) {
            $query->where('tipo', $tipo);
        }

        return response()->json($query->get());
    }

    /**
     * Calcular gratificaciones para todos los empleados vigentes
     */
    public function calcular(Request $request): JsonResponse
    {
        $request->validate([
            'tipo' => 'required|in:JULIO,DICIEMBRE',
            'anio' => 'required|integer|min:2020',
        ]);

        try {
            $resultado = $this->gratificacionService->calcularTodas(
                $request->tipo,
                $request->anio
            );

            return response()->json([
                'message' => 'Gratificaciones calculadas correctamente',
                'data' => $resultado,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error al calcular gratificaciones: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Marcar gratificación como pagada
     */
    public function marcarPagada(int $id): JsonResponse
    {
        try {
            $gratificacion = $this->gratificacionService->marcarPagada($id);

            return response()->json([
                'message' => 'Gratificación marcada como pagada',
                'data' => $gratificacion,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener gratificaciones de un empleado para un año
     */
    public function porEmpleado(int $empleadoId, int $anio): JsonResponse
    {
        $data = $this->gratificacionService->obtenerDelEmpleado($empleadoId, $anio);

        return response()->json($data);
    }
}
