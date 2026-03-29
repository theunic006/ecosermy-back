<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ContratoUnidad;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContratoUnidadController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = ContratoUnidad::orderBy('unidad')->orderBy('id', 'desc');

        if ($request->has('unidad') && $request->unidad) {
            $query->where('unidad', $request->unidad);
        }

        return response()->json($query->get());
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'unidad'      => 'required|string|max:50',
            'descripcion' => 'required|string',
        ]);

        $contrato = ContratoUnidad::create($request->only('unidad', 'descripcion'));

        return response()->json($contrato, 201);
    }

    public function show(ContratoUnidad $contratoUnidad): JsonResponse
    {
        return response()->json($contratoUnidad);
    }

    public function update(Request $request, ContratoUnidad $contratoUnidad): JsonResponse
    {
        $request->validate([
            'unidad'      => 'required|string|max:50',
            'descripcion' => 'required|string',
        ]);

        $contratoUnidad->update($request->only('unidad', 'descripcion'));

        return response()->json($contratoUnidad);
    }

    public function destroy(ContratoUnidad $contratoUnidad): JsonResponse
    {
        $contratoUnidad->delete();
        return response()->json(null, 204);
    }
}
