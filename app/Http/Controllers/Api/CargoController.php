<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cargo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class CargoController extends Controller
{
    public function index(): JsonResponse
    {
        $cargos = Cargo::orderBy('nombre')->get(['id', 'nombre', 'descripcion', 'activo']);
        return response()->json($cargos);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'nombre' => 'required|string',
            'descripcion' => 'nullable|string',
            'activo' => 'boolean',
        ]);
        $cargo = Cargo::create($request->only('nombre', 'descripcion', 'activo'));
        return response()->json($cargo, 201);
    }

    public function show(Cargo $cargo): JsonResponse
    {
        return response()->json($cargo);
    }

    public function update(Request $request, Cargo $cargo): JsonResponse
    {
        $request->validate([
            'nombre' => 'required|string',
            'descripcion' => 'nullable|string',
            'activo' => 'boolean',
        ]);
        $cargo->update($request->only('nombre', 'descripcion', 'activo'));
        return response()->json($cargo);
    }

    public function destroy(Cargo $cargo): JsonResponse
    {
        if ($cargo->empleados()->exists()) {
            return response()->json(['message' => 'No se puede eliminar, tiene empleados asignados.'], 422);
        }
        $cargo->delete();
        return response()->json(null, 204);
    }
}
