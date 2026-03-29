<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Periodo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PeriodoController extends Controller
{
    public function index(): JsonResponse
    {
        $periodos = Periodo::orderBy('anio', 'desc')
            ->orderBy('mes', 'desc')
            ->get()
            ->map(function ($periodo) {
                $periodo->nombre = $periodo->nombre;
                return $periodo;
            });
        return response()->json($periodos);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'mes' => 'required|integer|between:1,12',
            'anio' => 'required|integer|min:2020',
        ]);

        $periodo = Periodo::obtenerOCrear($request->mes, $request->anio);
        return response()->json($periodo, 201);
    }

    public function show(Periodo $periodo): JsonResponse
    {
        return response()->json($periodo);
    }

    public function update(Request $request, Periodo $periodo): JsonResponse
    {
        $request->validate([
            'observaciones' => 'nullable|string',
        ]);
        $periodo->update($request->only('observaciones'));
        return response()->json($periodo);
    }

    public function destroy(Periodo $periodo): JsonResponse
    {
        if ($periodo->estado !== 'ABIERTO') {
            return response()->json(['message' => 'Solo se pueden eliminar períodos abiertos.'], 422);
        }
        $periodo->delete();
        return response()->json(null, 204);
    }

    public function cerrar(Periodo $periodo): JsonResponse
    {
        $periodo->update([
            'estado' => 'CERRADO',
            'fecha_cierre' => now(),
            'cerrado_por' => auth()->id(),
        ]);
        return response()->json($periodo);
    }

    public function abrir(Periodo $periodo): JsonResponse
    {
        $periodo->update([
            'estado' => 'ABIERTO',
            'fecha_cierre' => null,
            'cerrado_por' => null,
        ]);
        return response()->json($periodo);
    }
}
