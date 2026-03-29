<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Concepto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConceptoController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Concepto::orderBy('orden')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'codigo' => 'required|string|max:10|unique:conceptos',
            'nombre' => 'required|string|max:100',
            'tipo' => 'required|in:INGRESO,DESCUENTO,APORTE_EMPLEADOR',
            'es_remunerativo' => 'boolean',
            'es_fijo' => 'boolean',
            'monto_fijo' => 'nullable|numeric',
            'porcentaje' => 'nullable|numeric',
        ]);
        $concepto = Concepto::create($request->all());
        return response()->json($concepto, 201);
    }

    public function show(Concepto $concepto): JsonResponse
    {
        return response()->json($concepto);
    }

    public function update(Request $request, Concepto $concepto): JsonResponse
    {
        $request->validate([
            'codigo' => 'required|string|max:10|unique:conceptos,codigo,' . $concepto->id,
            'nombre' => 'required|string|max:100',
            'tipo' => 'required|in:INGRESO,DESCUENTO,APORTE_EMPLEADOR',
        ]);
        $concepto->update($request->all());
        return response()->json($concepto);
    }

    public function destroy(Concepto $concepto): JsonResponse
    {
        $concepto->delete();
        return response()->json(null, 204);
    }
}
