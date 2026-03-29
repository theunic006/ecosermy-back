<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\VacacionesCobro;
use App\Models\Periodo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VacacionesCobroController extends Controller
{
    /**
     * Obtener cobros de vacaciones de un empleado en un periodo
     */
    public function porPeriodo(int $empleadoId, int $mes, int $anio): JsonResponse
    {
        $periodo = Periodo::where('mes', $mes)->where('anio', $anio)->first();
        if (!$periodo) {
            return response()->json([]);
        }

        $cobros = VacacionesCobro::where('empleado_id', $empleadoId)
            ->where('periodo_id', $periodo->id)
            ->orderBy('anio_periodo')
            ->get()
            ->map(fn($c) => [
                'id' => $c->id,
                'anio_periodo' => $c->anio_periodo,
                'fecha_inicio' => $c->fecha_inicio?->format('Y-m-d'),
                'fecha_fin' => $c->fecha_fin?->format('Y-m-d'),
                'fecha_cobro' => $c->fecha_cobro?->format('Y-m-d'),
                'detalle' => $c->detalle,
                'dias' => $c->dias,
            ]);

        return response()->json($cobros);
    }

    /**
     * Guardar/actualizar cobros de vacaciones (reemplaza todo para el periodo)
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'empleado_id' => 'required|exists:empleados,id',
            'mes' => 'required|integer|between:1,12',
            'anio' => 'required|integer|min:2020',
            'fecha_inicio' => 'nullable|date',
            'fecha_fin' => 'nullable|date',
            'detalle' => 'nullable|string|max:255',
            'dias' => 'nullable|integer|min:0',
            'periodos' => 'present|array',
            'periodos.*.anio_periodo' => 'required|integer|min:2018|max:2030',
        ]);

        try {
            $periodo = Periodo::obtenerOCrear($request->mes, $request->anio);

            // Eliminar cobros existentes de este empleado/periodo
            VacacionesCobro::where('empleado_id', $request->empleado_id)
                ->where('periodo_id', $periodo->id)
                ->delete();

            $cobros = [];
            foreach ($request->periodos as $p) {
                $cobros[] = VacacionesCobro::create([
                    'empleado_id' => $request->empleado_id,
                    'periodo_id' => $periodo->id,
                    'anio_periodo' => $p['anio_periodo'],
                    'fecha_inicio' => $request->fecha_inicio ?? null,
                    'fecha_fin' => $request->fecha_fin ?? null,
                    'fecha_cobro' => null,
                    'detalle' => $request->detalle ?? null,
                    'dias' => $request->dias ?? null,
                ]);
            }

            return response()->json([
                'message' => 'Cobro de vacaciones guardado correctamente',
                'cobros' => collect($cobros)->map(fn($c) => [
                    'id' => $c->id,
                    'anio_periodo' => $c->anio_periodo,
                    'fecha_inicio' => $c->fecha_inicio?->format('Y-m-d'),
                    'fecha_fin' => $c->fecha_fin?->format('Y-m-d'),
                    'fecha_cobro' => $c->fecha_cobro?->format('Y-m-d'),
                    'detalle' => $c->detalle,
                    'dias' => $c->dias,
                ]),
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Eliminar todos los cobros de un empleado en un periodo
     */
    public function destroy(int $empleadoId, int $mes, int $anio): JsonResponse
    {
        try {
            $periodo = Periodo::where('mes', $mes)->where('anio', $anio)->first();
            if ($periodo) {
                VacacionesCobro::where('empleado_id', $empleadoId)
                    ->where('periodo_id', $periodo->id)
                    ->delete();
            }

            return response()->json(['message' => 'Cobros de vacaciones eliminados']);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
