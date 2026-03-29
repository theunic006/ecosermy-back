<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SistemaPension;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SistemaPensionController extends Controller
{
    public function index(): JsonResponse
    {
        $sistemas = SistemaPension::orderBy('tipo')
            ->orderBy('nombre')
            ->get();
        return response()->json($sistemas);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'tipo' => 'required|in:ONP,AFP',
            'nombre' => 'required|string|max:100',
            'aporte' => 'nullable|numeric|min:0|max:100',
            'comision' => 'nullable|numeric|min:0|max:100',
            'seguro' => 'nullable|numeric|min:0|max:100',
        ]);

        $sistema = SistemaPension::create($request->all());
        return response()->json($sistema, 201);
    }

    public function show($id): JsonResponse
    {
        $sistemaPension = SistemaPension::findOrFail($id);
        return response()->json($sistemaPension);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $request->validate([
            'tipo' => 'required|in:ONP,AFP',
            'nombre' => 'required|string|max:100',
            'aporte' => 'nullable|numeric|min:0|max:100',
            'comision' => 'nullable|numeric|min:0|max:100',
            'seguro' => 'nullable|numeric|min:0|max:100',
            'activo' => 'boolean',
        ]);

        $sistemaPension = SistemaPension::findOrFail($id);
        $sistemaPension->update($request->all());
        return response()->json($sistemaPension);
    }

    public function destroy($id): JsonResponse
    {
        $sistemaPension = SistemaPension::findOrFail($id);
        $sistemaPension->delete();
        return response()->json(null, 204);
    }
}
