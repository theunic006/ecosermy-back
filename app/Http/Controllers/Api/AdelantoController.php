<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Adelanto;
use App\Models\AdelantoPago;
use App\Models\Periodo;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdelantoController extends Controller
{
    /**
     * Listar adelantos de un empleado
     */
    public function porEmpleado(int $empleadoId): JsonResponse
    {
        $adelantos = Adelanto::with('pagos.periodo')
            ->where('empleado_id', $empleadoId)
            ->orderByDesc('fecha_adelanto')
            ->get();

        return response()->json($adelantos);
    }

    /**
     * Crear un nuevo adelanto con sus cuotas programadas
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'empleado_id' => 'required|exists:empleados,id',
            'monto_total' => 'required|numeric|min:0.01',
            'num_cuotas' => 'required|integer|min:1|max:48',
            'tasa' => 'nullable|numeric|min:0|max:100',
            'fecha_adelanto' => 'required|date',
            'descripcion' => 'nullable|string|max:255',
            'mes_inicio_pago' => 'required|integer|between:1,12',
            'anio_inicio_pago' => 'required|integer|min:2020',
        ]);

        $montoTotal = (float) $request->monto_total;
        $tasa = (float) ($request->tasa ?? 0);
        $numCuotas = (int) $request->num_cuotas;
        $montoConInteres = round($montoTotal * (1 + $tasa / 100), 2);
        $montoCuota = round($montoConInteres / $numCuotas, 2);

        // Ajustar última cuota para cuadrar decimales
        $montoUltimaCuota = round($montoConInteres - ($montoCuota * ($numCuotas - 1)), 2);

        $fechaAdelanto = Carbon::parse($request->fecha_adelanto);
        $periodoAdelanto = Periodo::obtenerOCrear($fechaAdelanto->month, $fechaAdelanto->year);

        $adelanto = Adelanto::create([
            'empleado_id' => $request->empleado_id,
            'periodo_id' => $periodoAdelanto->id,
            'monto_total' => $montoTotal,
            'tasa' => $tasa,
            'monto_con_interes' => $montoConInteres,
            'num_cuotas' => $numCuotas,
            'monto_cuota' => $montoCuota,
            'cuotas_pagadas' => 0,
            'saldo_pendiente' => $montoConInteres,
            'estado' => 'PENDIENTE',
            'fecha_adelanto' => $fechaAdelanto,
            'descripcion' => $request->descripcion,
        ]);

        // Crear cuotas programadas empezando desde mes_inicio_pago
        $mesPago = (int) $request->mes_inicio_pago;
        $anioPago = (int) $request->anio_inicio_pago;

        for ($i = 1; $i <= $numCuotas; $i++) {
            $periodoPago = Periodo::obtenerOCrear($mesPago, $anioPago);
            $monto = ($i === $numCuotas) ? $montoUltimaCuota : $montoCuota;

            AdelantoPago::create([
                'adelanto_id' => $adelanto->id,
                'periodo_id' => $periodoPago->id,
                'num_cuota' => $i,
                'monto' => $monto,
                'estado' => 'PENDIENTE',
            ]);

            // Avanzar al siguiente mes
            $mesPago++;
            if ($mesPago > 12) {
                $mesPago = 1;
                $anioPago++;
            }
        }

        return response()->json($adelanto->load('pagos.periodo'), 201);
    }

    /**
     * Obtener pagos (cuotas) de un periodo para un empleado
     */
    public function pagosPorPeriodo(int $empleadoId, int $mes, int $anio): JsonResponse
    {
        $periodo = Periodo::where('mes', $mes)->where('anio', $anio)->first();

        if (!$periodo) {
            return response()->json(['pagos' => [], 'total' => 0]);
        }

        $pagos = AdelantoPago::with(['adelanto' => function ($q) {
                $q->select('id', 'monto_total', 'tasa', 'monto_con_interes', 'num_cuotas', 'fecha_adelanto', 'descripcion', 'estado');
            }])
            ->whereHas('adelanto', function ($q) use ($empleadoId) {
                $q->where('empleado_id', $empleadoId);
            })
            ->where('periodo_id', $periodo->id)
            ->orderBy('num_cuota')
            ->get();

        return response()->json([
            'pagos' => $pagos,
            'total' => $pagos->sum('monto'),
        ]);
    }

    /**
     * Actualizar un adelanto (solo si no tiene cuotas pagadas)
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $adelanto = Adelanto::findOrFail($id);

        $request->validate([
            'monto_total'      => 'required|numeric|min:0.01',
            'num_cuotas'       => 'required|integer|min:1|max:48',
            'tasa'             => 'nullable|numeric|min:0|max:100',
            'fecha_adelanto'   => 'required|date',
            'descripcion'      => 'nullable|string|max:255',
            'mes_inicio_pago'  => 'required|integer|between:1,12',
            'anio_inicio_pago' => 'required|integer|min:2020',
        ]);

        $montoTotal       = (float) $request->monto_total;
        $tasa             = (float) ($request->tasa ?? 0);
        $numCuotas        = (int)   $request->num_cuotas;
        $montoConInteres  = round($montoTotal * (1 + $tasa / 100), 2);
        $montoCuota       = round($montoConInteres / $numCuotas, 2);
        $montoUltimaCuota = round($montoConInteres - ($montoCuota * ($numCuotas - 1)), 2);

        $fechaAdelanto  = Carbon::parse($request->fecha_adelanto);
        $periodoAdelanto = Periodo::obtenerOCrear($fechaAdelanto->month, $fechaAdelanto->year);

        // Actualizar datos del adelanto
        $adelanto->update([
            'periodo_id'       => $periodoAdelanto->id,
            'monto_total'      => $montoTotal,
            'tasa'             => $tasa,
            'monto_con_interes'=> $montoConInteres,
            'num_cuotas'       => $numCuotas,
            'monto_cuota'      => $montoCuota,
            'saldo_pendiente'  => $montoConInteres,
            'estado'           => 'PENDIENTE',
            'fecha_adelanto'   => $fechaAdelanto,
            'descripcion'      => $request->descripcion,
        ]);

        // Eliminar cuotas antiguas y recrear
        $adelanto->pagos()->delete();

        $mesPago  = (int) $request->mes_inicio_pago;
        $anioPago = (int) $request->anio_inicio_pago;

        for ($i = 1; $i <= $numCuotas; $i++) {
            $periodoPago = Periodo::obtenerOCrear($mesPago, $anioPago);
            $monto = ($i === $numCuotas) ? $montoUltimaCuota : $montoCuota;

            AdelantoPago::create([
                'adelanto_id' => $adelanto->id,
                'periodo_id'  => $periodoPago->id,
                'num_cuota'   => $i,
                'monto'       => $monto,
                'estado'      => 'PENDIENTE',
            ]);

            $mesPago++;
            if ($mesPago > 12) { $mesPago = 1; $anioPago++; }
        }

        return response()->json($adelanto->load('pagos.periodo'));
    }

    /**
     * Eliminar un adelanto (solo si no tiene cuotas pagadas)
     */
    public function destroy(int $id): JsonResponse
    {
        $adelanto = Adelanto::findOrFail($id);

        $adelanto->pagos()->delete();
        $adelanto->delete();

        return response()->json(['message' => 'Adelanto eliminado']);
    }
}
