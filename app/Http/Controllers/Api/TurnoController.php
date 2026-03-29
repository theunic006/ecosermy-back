<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Turno;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class TurnoController extends Controller
{
    public function index(): JsonResponse
    {
        $turnos = Turno::orderBy('nombre')->get();
        return response()->json($turnos);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'nombre' => 'required|string|max:50',
            'dias_trabajo' => 'required|integer|min:1',
            'dias_descanso' => 'required|integer|min:1',
            'horas_jornada' => 'required|numeric|min:1',
            'descripcion' => 'nullable|string|max:255',
        ]);
        $turno = Turno::create($request->all());
        return response()->json($turno, 201);
    }

    public function show(Turno $turno): JsonResponse
    {
        return response()->json($turno);
    }

    public function update(Request $request, Turno $turno): JsonResponse
    {
        $request->validate([
            'nombre' => 'required|string|max:50',
            'dias_trabajo' => 'required|integer|min:1',
            'dias_descanso' => 'required|integer|min:1',
            'horas_jornada' => 'required|numeric|min:1',
            'descripcion' => 'nullable|string|max:255',
            'activo' => 'boolean',
        ]);
        $turno->update($request->all());
        return response()->json($turno);
    }

    public function destroy(Turno $turno): JsonResponse
    {
        if ($turno->empleados()->exists()) {
            return response()->json(['message' => 'No se puede eliminar, tiene empleados asignados.'], 422);
        }
        $turno->delete();
        return response()->json(null, 204);
    }
}
