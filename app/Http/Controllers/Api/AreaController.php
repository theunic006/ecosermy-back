<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Area;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class AreaController extends Controller
{
    public function index(): JsonResponse
    {
        // Cache en memoria del servidor web, no en BD
        $areas = Area::orderBy('nombre')->get(['id', 'nombre', 'descripcion', 'activo']);
        return response()->json($areas);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'nombre' => 'required|string|max:100',
            'descripcion' => 'nullable|string|max:255',
        ]);
        $area = Area::create($request->only('nombre', 'descripcion'));
        return response()->json($area, 201);
    }

    public function show(Area $area): JsonResponse
    {
        return response()->json($area);
    }

    public function update(Request $request, Area $area): JsonResponse
    {
        $request->validate([
            'nombre' => 'required|string|max:100',
            'descripcion' => 'nullable|string|max:255',
            'activo' => 'boolean',
        ]);
        $area->update($request->only('nombre', 'descripcion', 'activo'));
        return response()->json($area);
    }

    public function destroy(Area $area): JsonResponse
    {
        if ($area->empleados()->exists()) {
            return response()->json(['message' => 'No se puede eliminar, tiene empleados asignados.'], 422);
        }
        $area->delete();
        return response()->json(null, 204);
    }
}
