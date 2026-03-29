<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AsistenciaRequest;
use App\Models\Asistencia;
use App\Models\ActividadLog;
use App\Models\AdelantoDetalle;
use App\Models\Empleado;
use App\Models\HoraExtraDetalle;
use App\Services\TareoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TareoController extends Controller
{
    protected TareoService $tareoService;

    public function __construct(TareoService $tareoService)
    {
        $this->tareoService = $tareoService;
    }

    /**
     * Obtener tareo del mes
     */
    public function obtenerMes(Request $request, int $mes, int $anio): JsonResponse
    {
        $page = $request->input('page', 1);
        $perPage = $request->input('per_page', 15);
        $unidad = $request->input('unidad', null);
        $situacion = $request->input('situacion', null);
        $apellido = $request->input('apellido', null);
        $data = $this->tareoService->obtenerTareoMes($mes, $anio, null, $page, $perPage, $unidad, $situacion, $apellido);
        return response()->json($data);
    }

    /**
     * Obtener tareo por área
     */
    public function obtenerMesPorArea(Request $request, int $mes, int $anio, int $area_id): JsonResponse
    {
        $page = $request->input('page', 1);
        $perPage = $request->input('per_page', 15);
        $data = $this->tareoService->obtenerTareoMes($mes, $anio, $area_id, $page, $perPage);
        return response()->json($data);
    }

    /**
     * Registrar asistencia individual
     */
    public function registrarAsistencia(AsistenciaRequest $request): JsonResponse
    {
        try {
            $asistencia = $this->tareoService->registrarAsistencia($request->validated());

            $empleado = Empleado::find($request->empleado_id);
            ActividadLog::registrar([
                'modulo'      => 'tareo',
                'accion'      => 'crear',
                'descripcion' => "Registró asistencia: {$request->tipo_registro} · {$empleado->apellidos} · Día {$request->dia}/{$request->mes}/{$request->anio}",
                'datos_despues' => [
                    'empleado' => $empleado->apellidos ?? $request->empleado_id,
                    'dia' => $request->dia,
                    'tipo' => $request->tipo_registro,
                    'mes' => $request->mes,
                    'anio' => $request->anio,
                ],
                'registro_id'   => $asistencia->id,
                'registro_tipo' => Asistencia::class,
            ]);

            return response()->json($asistencia, 201);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Registrar asistencia masiva
     */
    public function registrarMasivo(Request $request): JsonResponse
    {
        $request->validate([
            'mes' => 'required|integer|between:1,12',
            'anio' => 'required|integer|min:2020',
            'registros' => 'required|array|min:1',
            'registros.*.empleado_id' => 'required|exists:empleados,id',
            'registros.*.dia' => 'required|integer|between:1,31',
            'registros.*.tipo_registro' => 'required|string|in:TD,TN,N,0.5,DL,LS,DM,V,LFA,LP,LM,LF,LT,TF,P,R,F,SU,LSG',
        ]);

        try {
            $data = $request->all();

            // Si no es administrador, filtrar registros que ya existen (no permitir sobrescribir)
            $user = auth()->user();
            if (!$user->hasRole('Administrador')) {
                $periodo = \App\Models\Periodo::where('mes', $data['mes'])->where('anio', $data['anio'])->first();
                if ($periodo) {
                    $existentes = \App\Models\Asistencia::where('periodo_id', $periodo->id)
                        ->get()
                        ->map(fn($a) => $a->empleado_id . '-' . $a->dia)
                        ->toArray();

                    $data['registros'] = array_values(array_filter($data['registros'], function ($reg) use ($existentes) {
                        return !in_array($reg['empleado_id'] . '-' . $reg['dia'], $existentes);
                    }));

                    if (empty($data['registros'])) {
                        return response()->json(['message' => 'No hay registros nuevos por guardar. Solo el administrador puede editar asistencias ya guardadas.', 'count' => 0]);
                    }
                }
            }

            $count = $this->tareoService->registrarMasivo($data);

            // Logging: registrar operación masiva
            if ($count > 0) {
                $empleadoIds = array_unique(array_column($data['registros'], 'empleado_id'));
                $nombres = Empleado::whereIn('id', $empleadoIds)->pluck('apellidos', 'id')->toArray();
                $tipos = array_unique(array_column($data['registros'], 'tipo_registro'));
                $dias = array_unique(array_column($data['registros'], 'dia'));
                sort($dias);

                $resumen = count($empleadoIds) <= 3
                    ? implode(', ', array_values($nombres))
                    : count($empleadoIds) . ' empleados';

                ActividadLog::registrar([
                    'modulo'      => 'tareo',
                    'accion'      => 'crear',
                    'descripcion' => "Registro masivo: {$count} asistencias · {$resumen} · Tipos: " . implode(',', $tipos) . " · {$data['mes']}/{$data['anio']}",
                    'datos_despues' => [
                        'cantidad' => $count,
                        'empleados' => $nombres,
                        'tipos' => $tipos,
                        'dias' => $dias,
                        'mes' => $data['mes'],
                        'anio' => $data['anio'],
                    ],
                ]);
            }

            return response()->json(['message' => "Se registraron {$count} asistencias.", 'count' => $count]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Eliminar asistencias en lote (limpiar celdas)
     */
    public function eliminarMasivo(Request $request): JsonResponse
    {
        $request->validate([
            'mes'                    => 'required|integer|between:1,12',
            'anio'                   => 'required|integer|min:2020',
            'registros'              => 'required|array|min:1',
            'registros.*.empleado_id' => 'required|exists:empleados,id',
            'registros.*.dia'        => 'required|integer|between:1,31',
        ]);

        try {
            $data = $request->all();

            // Capturar datos antes de eliminar para el log
            $empleadoIds = array_unique(array_column($data['registros'], 'empleado_id'));
            $nombres = Empleado::whereIn('id', $empleadoIds)->pluck('apellidos', 'id')->toArray();
            $dias = array_unique(array_column($data['registros'], 'dia'));
            sort($dias);

            $count = $this->tareoService->eliminarMasivo($data);

            if ($count > 0) {
                $resumen = count($empleadoIds) <= 3
                    ? implode(', ', array_values($nombres))
                    : count($empleadoIds) . ' empleados';

                ActividadLog::registrar([
                    'modulo'      => 'tareo',
                    'accion'      => 'eliminar',
                    'descripcion' => "Eliminó {$count} asistencias · {$resumen} · Días: " . implode(',', $dias) . " · {$data['mes']}/{$data['anio']}",
                    'datos_antes' => [
                        'cantidad' => $count,
                        'empleados' => $nombres,
                        'dias' => $dias,
                        'mes' => $data['mes'],
                        'anio' => $data['anio'],
                    ],
                ]);
            }

            return response()->json(['message' => "Se eliminaron {$count} asistencias.", 'count' => $count]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Actualizar asistencia
     */
    public function actualizar(int $id, Request $request): JsonResponse
    {
        $request->validate([
            'tipo_registro' => 'required|string|in:TD,TN,N,0.5,DL,LS,DM,V,LFA,LP,LM,LF,LT,TF,P,R,F,SU,LSG',
            'observacion' => 'nullable|string|max:255',
            'bono' => 'nullable|numeric|min:0|max:9999.99',
            'viaticos' => 'nullable|numeric|min:0|max:9999.99',
            'alimentacion' => 'nullable|numeric|min:0|max:9999.99',
        ]);

        $asistencia = Asistencia::findOrFail($id);
        $antes = [
            'tipo_registro' => $asistencia->tipo_registro,
            'bono' => $asistencia->bono,
            'viaticos' => $asistencia->viaticos,
            'alimentacion' => $asistencia->alimentacion,
        ];
        $horas = Asistencia::horasSegunTipo($request->tipo_registro);

        $asistencia->update([
            'tipo_registro' => $request->tipo_registro,
            'horas_trabajadas' => $horas,
            'observacion' => $request->observacion,
            'bono' => $request->bono ?? 0,
            'viaticos' => $request->viaticos ?? 0,
            'alimentacion' => $request->alimentacion ?? 0,
        ]);

        $empleado = Empleado::find($asistencia->empleado_id);
        ActividadLog::registrar([
            'modulo'      => 'tareo',
            'accion'      => 'editar',
            'descripcion' => "Editó celda tareo: {$antes['tipo_registro']}→{$request->tipo_registro} · {$empleado->apellidos} · Día {$asistencia->dia}",
            'datos_antes'  => $antes,
            'datos_despues' => [
                'tipo_registro' => $request->tipo_registro,
                'bono' => $request->bono ?? 0,
                'viaticos' => $request->viaticos ?? 0,
                'alimentacion' => $request->alimentacion ?? 0,
            ],
            'registro_id'   => $asistencia->id,
            'registro_tipo' => Asistencia::class,
        ]);

        return response()->json($asistencia);
    }

    /**
     * Resumen mensual general
     */
    public function resumenMensual(int $mes, int $anio): JsonResponse
    {
        $data = $this->tareoService->obtenerTareoMes($mes, $anio);
        return response()->json($data);
    }

    /**
     * Tareo de un empleado específico
     */
    public function tareoEmpleado(int $empleado_id, int $mes, int $anio): JsonResponse
    {
        $resumen = $this->tareoService->resumenEmpleado($empleado_id, $mes, $anio);
        return response()->json($resumen);
    }

    /**
     * Guardar extras mensuales de un empleado
     */
    public function guardarExtras(Request $request): JsonResponse
    {
        // Convertir strings vacíos a null
        $request->merge([
            'hora_extra_inicio' => $request->hora_extra_inicio !== '' ? $request->hora_extra_inicio : null,
            'hora_extra_fin'    => $request->hora_extra_fin    !== '' ? $request->hora_extra_fin    : null,
        ]);

        // Si el total es 0, limpiar inicio y fin
        if ((float)($request->hora_extra_total ?? 0) == 0) {
            $request->merge([
                'hora_extra_inicio' => null,
                'hora_extra_fin'    => null,
                'hora_extra_total'  => 0,
            ]);
        }

        $request->validate([
            'empleado_id' => 'required|exists:empleados,id',
            'mes' => 'required|integer|between:1,12',
            'anio' => 'required|integer|min:2020',
            'bono' => 'nullable|numeric|min:0|max:99999.99',
            'detalle_bono' => 'nullable|string|max:200',
            'viaticos' => 'nullable|numeric|min:0|max:99999.99',
            'detalle_movilidad' => 'nullable|string|max:200',
            'alimentacion' => 'nullable|numeric|min:0|max:99999.99',
            'detalle_alimentacion' => 'nullable|string|max:200',
            'hora_extra_inicio' => 'nullable|date_format:H:i',
            'hora_extra_fin' => 'nullable|date_format:H:i',
            'hora_extra_total' => 'nullable|numeric|min:0|max:9999.99',
            'otros_descuentos' => 'nullable|numeric|min:0|max:99999.99',
            'descripcion_otros_descuentos' => 'nullable|string|max:255',
        ]);

        try {
            $periodo = \App\Models\Periodo::obtenerOCrear($request->mes, $request->anio);
            
            // OPTIMIZACIÓN: No calcular días redondeados aquí para evitar demoras
            // Se calcularán al cerrar el período
            
            // Obtener el registro existente o crear uno nuevo
            $extra = \App\Models\EmpleadoExtra::firstOrNew([
                'empleado_id' => $request->empleado_id,
                'periodo_id' => $periodo->id,
            ]);

            // Si no es admin y el registro ya existe con valores, bloquear edición
            $user = auth()->user();
            if (!$user->hasRole('Administrador') && $extra->exists) {
                $camposConValor = collect(['bono', 'viaticos', 'alimentacion'])
                    ->filter(fn($campo) => $request->has($campo) && (float)($extra->$campo ?? 0) > 0);
                if ($camposConValor->isNotEmpty()) {
                    return response()->json(['message' => 'Solo el administrador puede editar extras ya guardados.'], 403);
                }
            }

            // Capturar valores antes del cambio
            $esNuevo = !$extra->exists;
            $antes = $esNuevo ? null : $extra->only([
                'bono', 'viaticos', 'alimentacion', 'hora_extra_total',
                'otros_descuentos', 'descripcion_otros_descuentos',
            ]);

            // Solo actualizar los campos que se enviaron
            if ($request->has('bono')) {
                $extra->bono = $request->bono;
            }
            if ($request->has('detalle_bono')) {
                $extra->detalle_bono = $request->detalle_bono ?: null;
            }
            if ($request->has('viaticos')) {
                $extra->viaticos = $request->viaticos;
            }
            if ($request->has('detalle_movilidad')) {
                $extra->detalle_movilidad = $request->detalle_movilidad ?: null;
            }
            if ($request->has('alimentacion')) {
                $extra->alimentacion = $request->alimentacion;
            }
            if ($request->has('detalle_alimentacion')) {
                $extra->detalle_alimentacion = $request->detalle_alimentacion ?: null;
            }
            if ($request->has('hora_extra_inicio')) {
                $extra->hora_extra_inicio = $request->hora_extra_inicio ?: null;
            }
            if ($request->has('hora_extra_fin')) {
                $extra->hora_extra_fin = $request->hora_extra_fin ?: null;
            }
            if ($request->has('hora_extra_total')) {
                $extra->hora_extra_total = $request->hora_extra_total ?? 0;
            }
            if ($request->has('otros_descuentos')) {
                $extra->otros_descuentos = $request->otros_descuentos ?? 0;
            }
            if ($request->has('descripcion_otros_descuentos')) {
                $extra->descripcion_otros_descuentos = $request->descripcion_otros_descuentos ?: null;
            }

            $extra->save();

            // Logging
            $empleado = Empleado::find($request->empleado_id);
            $cambiados = array_filter($request->only([
                'bono', 'viaticos', 'alimentacion', 'hora_extra_total',
                'otros_descuentos', 'descripcion_otros_descuentos',
            ]), fn($v) => $v !== null);
            $camposTexto = implode(', ', array_keys($cambiados));

            ActividadLog::registrar([
                'modulo'      => 'tareo',
                'accion'      => $esNuevo ? 'crear' : 'editar',
                'descripcion' => ($esNuevo ? 'Creó' : 'Editó') . " extras tareo: {$empleado->apellidos} · {$camposTexto} · {$request->mes}/{$request->anio}",
                'datos_antes'  => $antes,
                'datos_despues' => $cambiados,
                'registro_id'   => $extra->id,
                'registro_tipo' => \App\Models\EmpleadoExtra::class,
            ]);

            return response()->json([
                'message' => 'Extras guardados correctamente',
                'extra' => $extra
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Actualizar totales mensuales del tareo
     */
    public function actualizarTotales(Request $request): JsonResponse
    {
        $request->validate([
            'mes' => 'required|integer|between:1,12',
            'anio' => 'required|integer|min:2020',
        ]);

        try {
            $this->tareoService->actualizarDiasRedondeadosPorMes($request->mes, $request->anio);
            
            return response()->json([
                'message' => 'Totales actualizados correctamente',
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Acumular días extras de LT para el futuro
     */
    public function acumularDias(Request $request): JsonResponse
    {
        $request->validate([
            'empleado_id' => 'required|integer|exists:empleados,id',
            'mes' => 'required|integer|between:1,12',
            'anio' => 'required|integer|min:2020',
            'dia' => 'required|integer|between:1,31',
            'acumular' => 'boolean', // true para acumular, false para desacumular
        ]);

        try {
            $periodo = \App\Models\Periodo::obtenerOCrear($request->mes, $request->anio);
            
            // Buscar la asistencia específica
            $asistencia = \App\Models\Asistencia::where('empleado_id', $request->empleado_id)
                ->where('periodo_id', $periodo->id)
                ->where('dia', $request->dia)
                ->first();
            
            if (!$asistencia || $asistencia->tipo_registro !== 'LT') {
                return response()->json([
                    'message' => 'No se encontró una asistencia LT para este día'
                ], 422);
            }

            // Marcar o desmarcar como acumulado
            $acumular = $request->input('acumular', true);
            $asistencia->lt_acumulado = $acumular;
            $asistencia->save();

            // Calcular total de días acumulados
            $totalAcumulados = \App\Models\Asistencia::where('empleado_id', $request->empleado_id)
                ->where('periodo_id', $periodo->id)
                ->where('tipo_registro', 'LT')
                ->where('lt_acumulado', true)
                ->count() * 0.5;

            // Logging
            $empleado = Empleado::find($request->empleado_id);
            ActividadLog::registrar([
                'modulo'      => 'tareo',
                'accion'      => 'editar',
                'descripcion' => ($acumular ? 'Acumuló' : 'Desacumuló') . " día LT: {$empleado->apellidos} · Día {$request->dia} · Total: {$totalAcumulados}d",
                'datos_despues' => [
                    'empleado' => $empleado->apellidos,
                    'dia' => $request->dia,
                    'acumular' => $acumular,
                    'total_acumulados' => $totalAcumulados,
                ],
            ]);

            return response()->json([
                'message' => $acumular ? 'Días acumulados correctamente' : 'Días desacumulados correctamente',
                'dias_acumulados' => $totalAcumulados
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Usar días acumulados cuando se marca un DL
     */
    public function usarDiasAcumulados(Request $request): JsonResponse
    {
        $request->validate([
            'empleado_id' => 'required|integer|exists:empleados,id',
            'mes' => 'required|integer|between:1,12',
            'anio' => 'required|integer|min:2020',
        ]);

        try {
            $periodo = \App\Models\Periodo::obtenerOCrear($request->mes, $request->anio);
            
            // Calcular días acumulados desde asistencias
            $totalAcumulados = \App\Models\Asistencia::where('empleado_id', $request->empleado_id)
                ->where('periodo_id', $periodo->id)
                ->where('tipo_registro', 'LT')
                ->where('lt_acumulado', true)
                ->count() * 0.5;

            if ($totalAcumulados < 1.0) {
                return response()->json([
                    'message' => 'No tiene suficientes días acumulados. Necesita al menos 1 día completo.',
                    'dias_acumulados' => $totalAcumulados,
                    'dias_faltantes' => 1.0 - $totalAcumulados
                ], 422);
            }

            // Desmarcar 2 asistencias LT acumuladas (2 × 0.5 = 1.0 día)
            $asistenciasAcumuladas = \App\Models\Asistencia::where('empleado_id', $request->empleado_id)
                ->where('periodo_id', $periodo->id)
                ->where('tipo_registro', 'LT')
                ->where('lt_acumulado', true)
                ->orderBy('dia', 'asc')
                ->limit(2)
                ->get();

            foreach ($asistenciasAcumuladas as $asistencia) {
                $asistencia->lt_acumulado = false;
                $asistencia->save();
            }

            // Recalcular total
            $totalAcumulados = \App\Models\Asistencia::where('empleado_id', $request->empleado_id)
                ->where('periodo_id', $periodo->id)
                ->where('tipo_registro', 'LT')
                ->where('lt_acumulado', true)
                ->count() * 0.5;

            // Logging
            $empleado = Empleado::find($request->empleado_id);
            ActividadLog::registrar([
                'modulo'      => 'tareo',
                'accion'      => 'editar',
                'descripcion' => "Usó días acumulados: {$empleado->apellidos} · Restante: {$totalAcumulados}d",
                'datos_despues' => [
                    'empleado' => $empleado->apellidos,
                    'dias_restantes' => $totalAcumulados,
                ],
            ]);

            return response()->json([
                'message' => 'Día libre usado correctamente',
                'dias_acumulados' => $totalAcumulados
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Guardar múltiples detalles de horas extra para un empleado en un periodo
     */
    public function guardarHorasExtraDetalles(Request $request): JsonResponse
    {
        $request->validate([
            'empleado_id' => 'required|exists:empleados,id',
            'mes' => 'required|integer|between:1,12',
            'anio' => 'required|integer|min:2020',
            'detalles' => 'present|array',
            'detalles.*.fecha' => 'required|date',
            'detalles.*.hora_inicio' => 'nullable|date_format:H:i',
            'detalles.*.hora_fin' => 'nullable|date_format:H:i',
            'detalles.*.total_horas' => 'required|numeric|min:0|max:24',
        ]);

        try {
            $periodo = \App\Models\Periodo::obtenerOCrear($request->mes, $request->anio);

            // Eliminar detalles anteriores de este empleado/periodo
            HoraExtraDetalle::where('empleado_id', $request->empleado_id)
                ->where('periodo_id', $periodo->id)
                ->delete();

            $totalGeneral = 0;

            // Crear los nuevos detalles
            foreach ($request->detalles as $detalle) {
                if ((float)$detalle['total_horas'] > 0) {
                    HoraExtraDetalle::create([
                        'empleado_id' => $request->empleado_id,
                        'periodo_id' => $periodo->id,
                        'fecha' => $detalle['fecha'],
                        'hora_inicio' => $detalle['hora_inicio'] ?: null,
                        'hora_fin' => $detalle['hora_fin'] ?: null,
                        'total_horas' => $detalle['total_horas'],
                    ]);
                    $totalGeneral += (float)$detalle['total_horas'];
                }
            }

            // Actualizar el total en empleado_extras
            $extra = \App\Models\EmpleadoExtra::firstOrNew([
                'empleado_id' => $request->empleado_id,
                'periodo_id' => $periodo->id,
            ]);
            $extra->hora_extra_total = $totalGeneral;
            $extra->save();

            // Obtener los detalles guardados
            $detallesGuardados = HoraExtraDetalle::where('empleado_id', $request->empleado_id)
                ->where('periodo_id', $periodo->id)
                ->orderBy('fecha')
                ->get();

            // Logging
            $empleado = Empleado::find($request->empleado_id);
            ActividadLog::registrar([
                'modulo'      => 'tareo',
                'accion'      => 'editar',
                'descripcion' => "Guardó horas extra: {$empleado->apellidos} · {$totalGeneral}h · {$request->mes}/{$request->anio}",
                'datos_despues' => [
                    'empleado' => $empleado->apellidos,
                    'total_horas' => $totalGeneral,
                    'cant_registros' => $detallesGuardados->count(),
                    'mes' => $request->mes,
                    'anio' => $request->anio,
                ],
            ]);

            return response()->json([
                'message' => 'Horas extra guardadas correctamente',
                'detalles' => $detallesGuardados,
                'total' => $totalGeneral,
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Guardar múltiples detalles de adelantos para un empleado en un periodo
     */
    public function guardarAdelantoDetalles(Request $request): JsonResponse
    {
        $request->validate([
            'empleado_id' => 'required|exists:empleados,id',
            'mes' => 'required|integer|between:1,12',
            'anio' => 'required|integer|min:2020',
            'detalles' => 'present|array',
            'detalles.*.fecha' => 'required|date',
            'detalles.*.monto' => 'required|numeric|min:0|max:99999.99',
            'detalles.*.descripcion' => 'nullable|string|max:255',
        ]);

        try {
            $periodo = \App\Models\Periodo::obtenerOCrear($request->mes, $request->anio);

            // Eliminar detalles anteriores de este empleado/periodo
            AdelantoDetalle::where('empleado_id', $request->empleado_id)
                ->where('periodo_id', $periodo->id)
                ->delete();

            $totalGeneral = 0;

            // Crear los nuevos detalles
            foreach ($request->detalles as $detalle) {
                if ((float)$detalle['monto'] > 0) {
                    AdelantoDetalle::create([
                        'empleado_id' => $request->empleado_id,
                        'periodo_id' => $periodo->id,
                        'fecha' => $detalle['fecha'],
                        'monto' => $detalle['monto'],
                        'descripcion' => $detalle['descripcion'] ?? null,
                    ]);
                    $totalGeneral += (float)$detalle['monto'];
                }
            }

            // Obtener los detalles guardados
            $detallesGuardados = AdelantoDetalle::where('empleado_id', $request->empleado_id)
                ->where('periodo_id', $periodo->id)
                ->orderBy('fecha')
                ->get();

            // Logging
            $empleado = Empleado::find($request->empleado_id);
            ActividadLog::registrar([
                'modulo'      => 'tareo',
                'accion'      => 'editar',
                'descripcion' => "Guardó adelantos: {$empleado->apellidos} · S/{$totalGeneral} · {$request->mes}/{$request->anio}",
                'datos_despues' => [
                    'empleado' => $empleado->apellidos,
                    'total' => $totalGeneral,
                    'cant_registros' => $detallesGuardados->count(),
                    'mes' => $request->mes,
                    'anio' => $request->anio,
                ],
            ]);

            return response()->json([
                'message' => 'Adelantos guardados correctamente',
                'detalles' => $detallesGuardados,
                'total' => $totalGeneral,
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}

