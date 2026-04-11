<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Empleado;
use App\Models\HistorialLaboralPrevio;
use App\Models\VacacionesControl;
use Carbon\Carbon;
use Illuminate\Http\Request;

class HistorialLaboralController extends Controller
{
    // ═══════════════════════════════════════════════
    //  HISTORIAL LABORAL PREVIO
    // ═══════════════════════════════════════════════

    /**
     * Listar historial laboral previo de un empleado
     */
    public function indexHistorial(int $empleadoId)
    {
        $registros = HistorialLaboralPrevio::where('empleado_id', $empleadoId)
            ->orderBy('fecha_inicio', 'desc')
            ->get();

        // Calcular antigüedad total reconocida
        $totalAnios = 0;
        $totalMeses = 0;
        $totalDias = 0;

        foreach ($registros->where('reconocer_antiguedad', true) as $reg) {
            $totalAnios += $reg->anios;
            $totalMeses += $reg->meses;
            $totalDias += $reg->dias;
        }

        // Normalizar
        $totalMeses += intdiv($totalDias, 30);
        $totalDias = $totalDias % 30;
        $totalAnios += intdiv($totalMeses, 12);
        $totalMeses = $totalMeses % 12;

        return response()->json([
            'registros' => $registros,
            'antiguedad_reconocida' => [
                'anios' => $totalAnios,
                'meses' => $totalMeses,
                'dias' => $totalDias,
            ],
        ]);
    }

    /**
     * Crear registro de empleo previo
     */
    public function storeHistorial(Request $request, int $empleadoId)
    {
        $request->validate([
            'empresa' => 'required|string|max:200',
            'ruc' => 'nullable|string|max:20',
            'cargo' => 'nullable|string|max:150',
            'area' => 'nullable|string|max:150',
            'fecha_inicio' => 'required|date',
            'fecha_fin' => 'required|date|after_or_equal:fecha_inicio',
            'ultimo_sueldo_bruto' => 'nullable|numeric|min:0',
            'moneda' => 'nullable|string|max:3',
            'motivo_cese' => 'nullable|string|max:200',
            'cts_pendiente' => 'nullable|numeric|min:0',
            'vacaciones_pendientes_dias' => 'nullable|integer|min:0',
            'reconocer_antiguedad' => 'nullable|boolean',
            'observaciones' => 'nullable|string',
        ]);

        $empleado = Empleado::findOrFail($empleadoId);

        $registro = HistorialLaboralPrevio::create([
            'empleado_id' => $empleado->id,
            ...$request->only([
                'empresa', 'ruc', 'cargo', 'area',
                'fecha_inicio', 'fecha_fin',
                'ultimo_sueldo_bruto', 'moneda', 'motivo_cese',
                'cts_pendiente', 'vacaciones_pendientes_dias',
                'reconocer_antiguedad', 'observaciones',
            ]),
            'registrado_por' => auth()->id(),
        ]);

        return response()->json($registro, 201);
    }

    /**
     * Actualizar registro de empleo previo
     */
    public function updateHistorial(Request $request, int $id)
    {
        $request->validate([
            'empresa' => 'required|string|max:200',
            'ruc' => 'nullable|string|max:20',
            'cargo' => 'nullable|string|max:150',
            'area' => 'nullable|string|max:150',
            'fecha_inicio' => 'required|date',
            'fecha_fin' => 'required|date|after_or_equal:fecha_inicio',
            'ultimo_sueldo_bruto' => 'nullable|numeric|min:0',
            'moneda' => 'nullable|string|max:3',
            'motivo_cese' => 'nullable|string|max:200',
            'cts_pendiente' => 'nullable|numeric|min:0',
            'vacaciones_pendientes_dias' => 'nullable|integer|min:0',
            'reconocer_antiguedad' => 'nullable|boolean',
            'observaciones' => 'nullable|string',
        ]);

        $registro = HistorialLaboralPrevio::findOrFail($id);
        $registro->update($request->only([
            'empresa', 'ruc', 'cargo', 'area',
            'fecha_inicio', 'fecha_fin',
            'ultimo_sueldo_bruto', 'moneda', 'motivo_cese',
            'cts_pendiente', 'vacaciones_pendientes_dias',
            'reconocer_antiguedad', 'observaciones',
        ]));

        return response()->json($registro);
    }

    /**
     * Eliminar registro de empleo previo
     */
    public function destroyHistorial(int $id)
    {
        $registro = HistorialLaboralPrevio::findOrFail($id);
        $registro->delete();
        return response()->json(['message' => 'Registro eliminado']);
    }

    // ═══════════════════════════════════════════════
    //  VACACIONES CONTROL
    // ═══════════════════════════════════════════════

    /**
     * Listar control de vacaciones de un empleado
     */
    public function indexVacaciones(int $empleadoId)
    {
        $empleado = Empleado::findOrFail($empleadoId);
        $vacaciones = VacacionesControl::delEmpleado($empleadoId)->get();

        // Calcular antigüedad en años
        $antiguedadAnios = 0;
        if ($empleado->fecha_ingreso) {
            $fechaIngreso = \Carbon\Carbon::parse($empleado->fecha_ingreso);
            $fechaCese = $empleado->fecha_cese ? \Carbon\Carbon::parse($empleado->fecha_cese) : \Carbon\Carbon::today();
            $antiguedadAnios = $fechaIngreso->diffInYears($fechaCese);
        }

        // Resumen
        $totalPendientes = $vacaciones->sum('dias_pendientes');
        $totalGozados = $vacaciones->sum('dias_gozados');
        $totalVendidos = $vacaciones->sum('dias_vendidos');
        $vencidos = $vacaciones->where('estado', 'VENCIDO')->count();
        
        // Calcular jornal diario (sueldo base / 30)
        $jornalDiario = $empleado->sueldo_base ? ($empleado->sueldo_base / 30) : 0;

        return response()->json([
            'vacaciones' => $vacaciones,
            'resumen' => [
                'total_dias_pendientes' => $totalPendientes,
                'total_dias_gozados' => $totalGozados,
                'total_dias_vendidos' => $totalVendidos,
                'periodos_vencidos' => $vencidos,
                'antiguedad_anios' => $antiguedadAnios,
                'gozados_totales' => $totalGozados,
            ],
            'empleado' => [
                'id' => $empleado->id,
                'nombres' => $empleado->nombres,
                'apellidos' => $empleado->apellidos,
                'sueldo_base' => $empleado->sueldo_base,
                'jornal_diario' => $jornalDiario,
                'antiguedad_anios' => $antiguedadAnios,
                'gozados_totales' => $totalGozados,
            ],
        ]);
    }

    /**
     * Generar automáticamente los periodos de vacaciones desde fecha_ingreso
     */
    public function generarPeriodos(int $empleadoId)
    {
        $empleado = Empleado::findOrFail($empleadoId);

        if (!$empleado->fecha_ingreso) {
            return response()->json(['message' => 'El empleado no tiene fecha de ingreso'], 422);
        }

        $inicio = Carbon::parse($empleado->fecha_ingreso);
        $hoy = Carbon::today();
        $anioLaboral = 1;
        $creados = 0;

        while ($inicio->copy()->addYear()->subDay()->lte($hoy)) {
            $fin = $inicio->copy()->addYear()->subDay();

            // Solo crear si no existe
            $existe = VacacionesControl::where('empleado_id', $empleadoId)
                ->where('anio_laboral', $anioLaboral)
                ->exists();

            if (!$existe) {
                VacacionesControl::create([
                    'empleado_id' => $empleadoId,
                    'anio_laboral' => $anioLaboral,
                    'periodo_inicio' => $inicio->format('Y-m-d'),
                    'periodo_fin' => $fin->format('Y-m-d'),
                    'sueldo_base_referencia' => $empleado->sueldo_base,
                    'remuneracion_computable' => $empleado->sueldo_base,
                    'dias_derecho' => 30,
                    'dias_pendientes' => 30,
                    'estado' => 'PENDIENTE',
                    'registrado_por' => auth()->id(),
                ]);
                $creados++;
            }

            $inicio = $fin->copy()->addDay();
            $anioLaboral++;
        }

        return response()->json([
            'message' => "Se generaron {$creados} periodo(s) de vacaciones",
            'creados' => $creados,
        ]);
    }

    /**
     * Actualizar un periodo de vacaciones (registrar goce, venta, etc.)
     */
    public function updateVacaciones(Request $request, int $id)
    {
        $request->validate([
            'dias_gozados' => 'nullable|integer|min:0|max:30',
            'dias_vendidos' => 'nullable|integer|min:0|max:15',
            'monto_vendido' => 'nullable|numeric|min:0',
            'monto_pagado_vacaciones' => 'nullable|numeric|min:0',
            'fecha_inicio_goce' => 'nullable|date',
            'fecha_fin_goce' => 'nullable|date',
            'estado' => 'nullable|in:PENDIENTE,PARCIAL,GOZADO,VENCIDO',
            'doble_pago' => 'nullable|boolean',
            'sueldo_base_referencia' => 'nullable|numeric|min:0',
            'remuneracion_computable' => 'nullable|numeric|min:0',
            'observaciones' => 'nullable|string',
        ]);

        $vacacion = VacacionesControl::findOrFail($id);
        $vacacion->update($request->only([
            'dias_gozados', 'dias_vendidos',
            'monto_vendido', 'monto_pagado_vacaciones',
            'fecha_inicio_goce', 'fecha_fin_goce',
            'estado', 'doble_pago',
            'sueldo_base_referencia', 'remuneracion_computable',
            'observaciones',
        ]));

        return response()->json($vacacion->fresh());
    }

    /**
     * Eliminar un periodo de vacaciones
     */
    public function destroyVacaciones(int $id)
    {
        $vacacion = VacacionesControl::findOrFail($id);
        $vacacion->delete();
        return response()->json(['message' => 'Periodo eliminado']);
    }

    // ═══════════════════════════════════════════════
    //  RESUMEN GENERAL DEL EMPLEADO
    // ═══════════════════════════════════════════════

    /**
     * Dashboard completo de un empleado: antigüedad, vacaciones, beneficios
     */
    public function resumenEmpleado(int $empleadoId)
    {
        $empleado = Empleado::with(['cargo', 'area', 'sistemaPension'])->findOrFail($empleadoId);

        // Antigüedad actual en la empresa
        $fechaIngreso = Carbon::parse($empleado->fecha_ingreso);
        $hoy = Carbon::today();
        $diffActual = $fechaIngreso->diff($hoy);

        // Antigüedad reconocida de empleos anteriores
        $historial = HistorialLaboralPrevio::where('empleado_id', $empleadoId)
            ->where('reconocer_antiguedad', true)
            ->get();

        $prevAnios = $historial->sum('anios');
        $prevMeses = $historial->sum('meses');
        $prevDias = $historial->sum('dias');

        // Normalizar
        $prevMeses += intdiv($prevDias, 30);
        $prevDias = $prevDias % 30;
        $prevAnios += intdiv($prevMeses, 12);
        $prevMeses = $prevMeses % 12;

        // Antigüedad total
        $totalDias = $diffActual->days + ($prevAnios * 365 + $prevMeses * 30 + $prevDias);
        $totalAnios = intdiv($totalDias, 365);
        $residuo = $totalDias % 365;
        $totalMeses = intdiv($residuo, 30);
        $totalDiasR = $residuo % 30;

        // Vacaciones pendientes
        $vacaciones = VacacionesControl::delEmpleado($empleadoId)->get();
        $vacPendientes = $vacaciones->sum('dias_pendientes');

        return response()->json([
            'empleado' => $empleado,
            'antiguedad_empresa' => [
                'anios' => $diffActual->y,
                'meses' => $diffActual->m,
                'dias' => $diffActual->d,
            ],
            'antiguedad_previa_reconocida' => [
                'anios' => $prevAnios,
                'meses' => $prevMeses,
                'dias' => $prevDias,
                'total_registros' => $historial->count(),
            ],
            'antiguedad_total' => [
                'anios' => $totalAnios,
                'meses' => $totalMeses,
                'dias' => $totalDiasR,
            ],
            'vacaciones' => [
                'dias_pendientes_total' => $vacPendientes,
                'periodos' => $vacaciones->count(),
                'vencidos' => $vacaciones->where('estado', 'VENCIDO')->count(),
            ],
        ]);
    }
}
