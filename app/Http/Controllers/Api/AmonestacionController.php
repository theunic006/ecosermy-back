<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Amonestacion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AmonestacionController extends Controller
{
    /**
     * Listar todas, o filtrar por empleado_id
     */
    public function index(Request $request): JsonResponse
    {
        $query = Amonestacion::with(['empleado.cargo', 'empleado.area'])
            ->orderBy('fecha', 'desc');

        if ($request->filled('empleado_id')) {
            $query->where('empleado_id', $request->empleado_id);
        }

        if ($request->filled('tipo')) {
            $query->where('tipo', $request->tipo);
        }

        return response()->json($query->get());
    }

    /**
     * Crear nueva amonestación
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'empleado_id' => 'required|exists:empleados,id',
            'tipo'        => 'required|string|max:50',
            'motivo'      => 'required|string',
            'fecha'       => 'required|date',
        ]);

        $amonestacion = Amonestacion::create($data);
        $amonestacion->load(['empleado.cargo', 'empleado.area']);

        return response()->json($amonestacion, 201);
    }

    /**
     * Mostrar una amonestación
     */
    public function show(Amonestacion $amonestacion): JsonResponse
    {
        return response()->json($amonestacion->load(['empleado.cargo', 'empleado.area']));
    }

    /**
     * Actualizar amonestación
     */
    public function update(Request $request, Amonestacion $amonestacion): JsonResponse
    {
        $data = $request->validate([
            'tipo'   => 'required|string|max:50',
            'motivo' => 'required|string',
            'fecha'  => 'required|date',
        ]);

        $amonestacion->update($data);
        $amonestacion->load(['empleado.cargo', 'empleado.area']);

        return response()->json($amonestacion);
    }

    /**
     * Eliminar amonestación
     */
    public function destroy(Amonestacion $amonestacion): JsonResponse
    {
        $amonestacion->delete();
        return response()->json(['message' => 'Amonestación eliminada']);
    }
}
