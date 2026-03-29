<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DescuentoJudicial;
use App\Models\Empleado;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DescuentoJudicialController extends Controller
{
    /**
     * Listar todos los descuentos judiciales de un empleado.
     */
    public function porEmpleado(int $empleadoId): JsonResponse
    {
        $descuentos = DescuentoJudicial::where('empleado_id', $empleadoId)
            ->orderBy('activo', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($descuentos);
    }

    /**
     * Guardar un nuevo descuento judicial.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'empleado_id'           => 'required|exists:empleados,id',
            'nombre_beneficiario'   => 'required|string|max:100',
            'apellidos_beneficiario'=> 'required|string|max:100',
            'monto'                 => 'required|numeric|min:0',
            'expediente'            => 'nullable|string|max:80',
            'juzgado'               => 'nullable|string|max:150',
            'numero_cuenta_beneficiario' => 'nullable|string|max:30',
            'banco_beneficiario'         => 'nullable|string|max:50',
            'concepto'              => 'nullable|string|max:150',
            'activo'                => 'boolean',
            'observaciones'         => 'nullable|string',
        ]);

        $descuento = DescuentoJudicial::create($data);

        return response()->json($descuento, 201);
    }

    /**
     * Actualizar un descuento judicial.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $descuento = DescuentoJudicial::findOrFail($id);

        $data = $request->validate([
            'nombre_beneficiario'   => 'sometimes|required|string|max:100',
            'apellidos_beneficiario'=> 'sometimes|required|string|max:100',
            'monto'                 => 'sometimes|required|numeric|min:0',
            'expediente'            => 'nullable|string|max:80',
            'juzgado'               => 'nullable|string|max:150',
            'numero_cuenta_beneficiario' => 'nullable|string|max:30',
            'banco_beneficiario'         => 'nullable|string|max:50',
            'concepto'              => 'nullable|string|max:150',
            'activo'                => 'boolean',
            'observaciones'         => 'nullable|string',
        ]);

        $descuento->update($data);

        return response()->json($descuento);
    }

    /**
     * Eliminar un descuento judicial.
     */
    public function destroy(int $id): JsonResponse
    {
        $descuento = DescuentoJudicial::findOrFail($id);
        $descuento->delete();

        return response()->json(null, 204);
    }
}
