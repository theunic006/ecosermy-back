<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ContratoHistorial;
use App\Models\Empleado;
use App\Models\EmpleadoSueldoPeriodo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ContratoHistorialController extends Controller
{
    /**
     * Listar todo el historial (con filtros opcionales)
     */
    public function index(Request $request): JsonResponse
    {
        $user  = $request->user();
        $query = ContratoHistorial::with(['empleado:id,codigo_trabajador,apellidos,nombres,dni,unidad,area_id'])
            ->orderBy('created_at', 'desc');

        // Filtrar por unidades permitidas del usuario
        if ($user->unidad && count($user->unidad) > 0) {
            $query->whereHas('empleado', fn ($q) => $q->whereIn('unidad', $user->unidad));
        }

        if ($request->has('empleado_id')) {
            $query->where('empleado_id', $request->empleado_id);
        }

        $historial = $query->get();
        return response()->json($historial);
    }

    /**
     * Historial de un empleado específico
     */
    public function porEmpleado(int $empleadoId): JsonResponse
    {
        $historial = ContratoHistorial::where('empleado_id', $empleadoId)
            ->orderBy('contrato_numero', 'desc')
            ->get()
            ->unique('contrato_numero') // evitar duplicados del mismo contrato_numero
            ->values();

        return response()->json($historial);
    }

    /**
     * Crear registro manual en historial
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'empleado_id' => 'required|exists:empleados,id',
            'fecha_inicio' => 'required|date',
            'fecha_fin' => 'nullable|date|after_or_equal:fecha_inicio',
            'fecha_cese' => 'nullable|date',
            'tipo_contrato' => 'nullable|string|max:50',
            'cargo' => 'nullable|string|max:150',
            'area' => 'nullable|string|max:150',
            'sueldo' => 'nullable|numeric|min:0',
            'situacion' => 'nullable|string|in:VIGENTE,CESADO',
            'motivo_cese' => 'nullable|string|max:255',
            'observaciones' => 'nullable|string',
        ]);

        $data = $request->all();
        $data['contrato_numero'] = ContratoHistorial::siguienteNumero($request->empleado_id);
        $data['registrado_por'] = auth()->id();

        $contrato = ContratoHistorial::create($data);

        // Sincronizar sueldo por periodo
        if (!empty($data['sueldo'])) {
            EmpleadoSueldoPeriodo::sincronizarDesdeContrato(
                $contrato->empleado_id,
                (float) $data['sueldo'],
                $contrato->fecha_inicio,
                $contrato->fecha_fin,
                $contrato->id
            );
        }

        return response()->json($contrato->load('empleado:id,codigo_trabajador,apellidos,nombres,dni'), 201);
    }

    /**
     * Actualizar registro del historial
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $contrato = ContratoHistorial::findOrFail($id);

        $request->validate([
            'fecha_inicio' => 'sometimes|date',
            'fecha_fin' => 'nullable|date|after_or_equal:fecha_inicio',
            'fecha_cese' => 'nullable|date',
            'tipo_contrato' => 'nullable|string|max:50',
            'cargo' => 'nullable|string|max:150',
            'area' => 'nullable|string|max:150',
            'situacion' => 'nullable|string|in:VIGENTE,CESADO',
            'motivo_cese' => 'nullable|string|max:255',
            'observaciones' => 'nullable|string',
        ]);

        // No incluir sueldo en contratos_historial — va a empleado_sueldo_periodo
        $contrato->update($request->except(['sueldo', 'sueldo_base']));

        return response()->json($contrato);
    }

    /**
     * Actualizar una renovación ya guardada (contrato historial + empleado)
     * Sin crear nuevos registros, solo edita el existente.
     */
    public function actualizarRenovacion(Request $request, int $contratoId): JsonResponse
    {
        $request->validate([
            'fecha_inicio' => 'required|date',
            'fecha_fin' => 'nullable|date|after_or_equal:fecha_inicio',
            'tipo_contrato' => 'nullable|string|max:50',
            'cargo_id' => 'nullable|exists:cargos,id',
            'area_id' => 'nullable|exists:areas,id',
            'sueldo_base' => 'nullable|numeric|min:0',
            'unidad' => 'nullable|string|max:100',
            'categoria' => 'nullable|string|max:50',
        ]);

        $contrato = ContratoHistorial::findOrFail($contratoId);
        $empleado = Empleado::with(['cargo', 'area'])->findOrFail($contrato->empleado_id);

        // Actualizar contrato historial
        $contratoData = [
            'fecha_inicio' => $request->fecha_inicio,
            'fecha_fin' => $request->fecha_fin,
            'tipo_contrato' => $request->tipo_contrato ?? $contrato->tipo_contrato,
            'estado_proceso' => ContratoHistorial::ESTADO_PENDIENTE_FIRMA,
        ];
        if ($request->cargo_id) {
            $contratoData['cargo'] = \App\Models\Cargo::find($request->cargo_id)?->nombre;
        }
        if ($request->area_id) {
            $contratoData['area'] = \App\Models\Area::find($request->area_id)?->nombre;
        }
        $contrato->update($contratoData);

        // Actualizar empleado
        $updateData = [
            'contrato_inicio' => $request->fecha_inicio,
            'contrato_fin' => $request->fecha_fin,
        ];
        if ($request->cargo_id)      $updateData['cargo_id']      = $request->cargo_id;
        if ($request->area_id)       $updateData['area_id']       = $request->area_id;
        if ($request->sueldo_base)   $updateData['sueldo_base']   = $request->sueldo_base;
        if ($request->tipo_contrato) $updateData['tipo_contrato'] = $request->tipo_contrato;
        if ($request->unidad)        $updateData['unidad']        = $request->unidad;
        if ($request->categoria)     $updateData['categoria']     = $request->categoria;

        $empleado->update($updateData);

        // Sincronizar sueldo por periodo con los nuevos datos del contrato
        EmpleadoSueldoPeriodo::sincronizarDesdeContrato(
            $empleado->id,
            (float) ($request->sueldo_base ?? $empleado->sueldo_base),
            $request->fecha_inicio,
            $request->fecha_fin,
            $contrato->id
        );

        return response()->json([
            'message' => 'Renovación actualizada correctamente',
            'contrato' => $contrato->fresh(),
            'empleado' => $empleado->fresh()->load(['cargo', 'area']),
        ]);
    }

    /**
     * Eliminar registro del historial
     * Al eliminar, restaura los datos del contrato anterior en la tabla empleados
     */
    public function destroy(int $id): JsonResponse
    {
        $contrato = ContratoHistorial::findOrFail($id);
        $empleadoId = $contrato->empleado_id;

        // Eliminar el archivo firmado si existe
        if ($contrato->documento_firmado_ruta && Storage::disk('contratos')->exists($contrato->documento_firmado_ruta)) {
            Storage::disk('contratos')->delete($contrato->documento_firmado_ruta);
        }

        $contrato->delete();

        // Buscar el contrato anterior más reciente (ya sin el eliminado)
        $contratoAnterior = ContratoHistorial::where('empleado_id', $empleadoId)
            ->orderBy('contrato_numero', 'desc')
            ->first();

        $empleado = Empleado::find($empleadoId);
        if ($empleado && $contratoAnterior) {
            // Restaurar fechas y datos del contrato anterior en el empleado
            $empleado->update([
                'contrato_inicio'      => $contratoAnterior->fecha_inicio,
                'contrato_fin'         => $contratoAnterior->fecha_fin,
                'situacion_contractual'=> $contratoAnterior->situacion === 'CESADO' ? 'CESADO' : 'VIGENTE',
                'fecha_cese'           => $contratoAnterior->fecha_cese,
                'motivo_cese'          => $contratoAnterior->motivo_cese,
            ]);
        } elseif ($empleado && !$contratoAnterior) {
            // Sin contratos: limpiar fechas
            $empleado->update([
                'contrato_inicio' => null,
                'contrato_fin'    => null,
            ]);
        }

        return response()->json(null, 204);
    }

    /**
     * Recontratar: cierra contrato actual como CESADO y abre uno nuevo VIGENTE
     */
    public function recontratar(Request $request): JsonResponse
    {
        $request->validate([
            'empleado_id' => 'required|exists:empleados,id',
            'fecha_inicio' => 'required|date',
            'fecha_fin' => 'nullable|date|after_or_equal:fecha_inicio',
            'tipo_contrato' => 'nullable|string|max:50',
            'cargo_id' => 'nullable|exists:cargos,id',
            'area_id' => 'nullable|exists:areas,id',
            'sueldo_base' => 'nullable|numeric|min:0',
            'unidad' => 'nullable|string|max:100',
            'categoria' => 'nullable|string|max:50',
            'observaciones' => 'nullable|string',
        ]);

        $empleado = Empleado::with(['cargo', 'area'])->findOrFail($request->empleado_id);

        // 1. Cerrar contratos anteriores SOLO si ya vencieron (fecha_fin < hoy).
        $hoy = now()->toDateString();
        ContratoHistorial::where('empleado_id', $empleado->id)
            ->where('situacion', 'VIGENTE')
            ->whereNotNull('fecha_fin')
            ->where('fecha_fin', '<', $hoy)
            ->each(function ($c) {
                $c->update([
                    'situacion'   => 'CESADO',
                    'fecha_cese'  => $c->fecha_fin,
                    'motivo_cese' => 'Fin de contrato',
                ]);
            });

        // 2. Crear nuevo registro de contrato en historial
        $nuevoContrato = ContratoHistorial::create([
            'empleado_id' => $empleado->id,
            'contrato_numero' => ContratoHistorial::siguienteNumero($empleado->id),
            'fecha_inicio' => $request->fecha_inicio,
            'fecha_fin' => $request->fecha_fin,
            'tipo_contrato' => $request->tipo_contrato ?? $empleado->tipo_contrato,
            'cargo' => $request->cargo_id 
                ? \App\Models\Cargo::find($request->cargo_id)?->nombre 
                : $empleado->cargo?->nombre,
            'area' => $request->area_id 
                ? \App\Models\Area::find($request->area_id)?->nombre 
                : $empleado->area?->nombre,
            'situacion' => 'VIGENTE',
            'estado_proceso' => ContratoHistorial::ESTADO_PENDIENTE_FIRMA,
            'decidido_por' => auth()->id(),
            'fecha_decision' => now()->toDateString(),
            'observaciones' => $request->observaciones ?? 'Recontratación/Renovación',
            'registrado_por' => auth()->id(),
        ]);

        // 3. Actualizar el empleado con los nuevos datos del contrato
        $updateData = [
            'situacion_contractual' => 'VIGENTE',
            'contrato_inicio' => $request->fecha_inicio,
            'contrato_fin' => $request->fecha_fin,
            'fecha_cese' => null,
            'motivo_cese' => null,
        ];
        if ($request->cargo_id)    $updateData['cargo_id']    = $request->cargo_id;
        if ($request->area_id)     $updateData['area_id']     = $request->area_id;
        if ($request->sueldo_base) $updateData['sueldo_base'] = $request->sueldo_base;
        if ($request->tipo_contrato) $updateData['tipo_contrato'] = $request->tipo_contrato;
        if ($request->unidad)      $updateData['unidad']      = $request->unidad;
        if ($request->categoria)   $updateData['categoria']   = $request->categoria;

        $empleado->update($updateData);

        // Sincronizar sueldo por periodo para el nuevo contrato renovado
        EmpleadoSueldoPeriodo::sincronizarDesdeContrato(
            $empleado->id,
            (float) ($request->sueldo_base ?? $empleado->sueldo_base),
            $request->fecha_inicio,
            $request->fecha_fin,
            $nuevoContrato->id
        );

        return response()->json([
            'message' => 'Contrato renovado exitosamente',
            'contrato' => $nuevoContrato,
            'empleado' => $empleado->fresh()->load(['cargo', 'area', 'turno', 'sistemaPension']),
        ]);
    }

    /**
     * No Renovar: marca contrato como no_renovado y cesa al empleado
     */
    public function noRenovar(Request $request, int $empleadoId): JsonResponse
    {
        $request->validate([
            'motivo' => 'required|string|max:500',
        ]);

        $empleado = Empleado::findOrFail($empleadoId);

        // Buscar el contrato vigente actual
        $contrato = ContratoHistorial::where('empleado_id', $empleadoId)
            ->where('situacion', 'VIGENTE')
            ->orderBy('contrato_numero', 'desc')
            ->first();

        if (!$contrato) {
            return response()->json(['message' => 'No se encontró un contrato vigente para este empleado'], 404);
        }

        // Actualizar contrato: marcar como no renovado
        $contrato->update([
            'situacion'             => 'CESADO',
            'estado_proceso'        => ContratoHistorial::ESTADO_NO_RENOVADO,
            'fecha_cese'            => $contrato->fecha_fin ?? now()->toDateString(),
            'motivo_cese'           => 'No renovación de contrato',
            'motivo_no_renovacion'  => $request->motivo,
            'decidido_por'          => auth()->id(),
            'fecha_decision'        => now()->toDateString(),
        ]);

        // Cesar al empleado
        $empleado->update([
            'situacion_contractual' => 'CESADO',
            'fecha_cese'            => $contrato->fecha_fin ?? now()->toDateString(),
            'motivo_cese'           => 'No renovación: ' . $request->motivo,
        ]);

        return response()->json([
            'message'  => 'Contrato marcado como no renovado. Empleado cesado.',
            'contrato' => $contrato->fresh(),
            'empleado' => $empleado->fresh(),
        ]);
    }

    /**
     * Reactivar: revierte un contrato CESADO a VIGENTE y reactiva al empleado
     */
    public function reactivar(int $contratoId): JsonResponse
    {
        $contrato = ContratoHistorial::with('empleado')->findOrFail($contratoId);

        if ($contrato->situacion !== 'CESADO') {
            return response()->json(['message' => 'El contrato no está en estado CESADO'], 422);
        }

        // Revertir el contrato a VIGENTE
        $contrato->update([
            'situacion'            => 'VIGENTE',
            'estado_proceso'       => ContratoHistorial::ESTADO_PENDIENTE_FIRMA,
            'fecha_cese'           => null,
            'motivo_cese'          => null,
            'motivo_no_renovacion' => null,
            'fecha_decision'       => now()->toDateString(),
            'decidido_por'         => auth()->id(),
        ]);

        // Revertir al empleado a VIGENTE
        $empleado = $contrato->empleado;
        if ($empleado) {
            $empleado->update([
                'situacion_contractual' => 'VIGENTE',
                'fecha_cese'            => null,
                'motivo_cese'           => null,
            ]);
        }

        return response()->json([
            'message'  => 'Contrato reactivado correctamente. Empleado ahora está VIGENTE.',
            'contrato' => $contrato->fresh(),
            'empleado' => $empleado?->fresh(),
        ]);
    }

    /**
     * Subir contrato firmado (escaneado PDF)
     */
    public function subirContratoFirmado(Request $request, int $contratoId): JsonResponse
    {
        $request->validate([
            'archivo' => 'required|file|mimes:pdf|max:2048', // Solo PDF, máx 2MB
        ]);

        $contrato = ContratoHistorial::with('empleado')->findOrFail($contratoId);
        $empleado = $contrato->empleado;

        // Determinar carpeta dentro de contratos/{unidad_slug}/
        $unidad = $empleado->unidad ?? 'SIN_UNIDAD';
        $unidadSlug = strtolower(str_replace([' ', '/'], ['_', '_'], $unidad));
        $carpetaRelativa = $unidadSlug;

        // Nombre del archivo: DNI_ContratoN_fecha.ext
        $archivo = $request->file('archivo');
        $extension = $archivo->getClientOriginalExtension();
        $nombreArchivo = sprintf(
            '%s_Contrato%d_%s.%s',
            $empleado->dni ?? $empleado->id,
            $contrato->contrato_numero,
            now()->format('Y-m-d'),
            $extension
        );

        // Eliminar archivo anterior si existe
        if ($contrato->documento_firmado_ruta && Storage::disk('contratos')->exists($contrato->documento_firmado_ruta)) {
            Storage::disk('contratos')->delete($contrato->documento_firmado_ruta);
        }

        // Guardar archivo usando disco contratos (./contratos/{unidad}/{archivo})
        $rutaRelativa = $carpetaRelativa . '/' . $nombreArchivo;
        Storage::disk('contratos')->putFileAs($carpetaRelativa, $archivo, $nombreArchivo);

        // Actualizar contrato
        $contrato->update([
            'documento_firmado_ruta' => $rutaRelativa,
            'estado_proceso'         => ContratoHistorial::ESTADO_FIRMADO,
        ]);

        return response()->json([
            'message' => 'Contrato firmado subido correctamente',
            'contrato' => $contrato->fresh(),
            'ruta' => $rutaRelativa,
        ]);
    }

    /**
     * Descargar contrato firmado
     */
    public function descargarContratoFirmado(int $contratoId)
    {
        $contrato = ContratoHistorial::with('empleado')->findOrFail($contratoId);

        if (!$contrato->documento_firmado_ruta || !Storage::disk('contratos')->exists($contrato->documento_firmado_ruta)) {
            return response()->json(['message' => 'No se encontró el documento firmado'], 404);
        }

        $empleado = $contrato->empleado;
        $extension = pathinfo($contrato->documento_firmado_ruta, PATHINFO_EXTENSION);
        $nombreDescarga = sprintf(
            'Contrato_Firmado_%s_%s_N%d.%s',
            $empleado->dni ?? 'SIN_DNI',
            str_replace(' ', '_', $empleado->apellidos ?? 'EMPLEADO'),
            $contrato->contrato_numero,
            $extension
        );

        $rutaAbsoluta = Storage::disk('contratos')->path($contrato->documento_firmado_ruta);
        return response()->download($rutaAbsoluta, $nombreDescarga);
    }

    /**
     * Generar historial inicial para empleados que ya existen
     * (útil para migración de datos)
     */
    public function generarHistorialExistente(): JsonResponse
    {
        $empleados = Empleado::with(['cargo', 'area'])->get();
        $count = 0;

        foreach ($empleados as $empleado) {
            // Solo crear si no tiene historial aún
            if (ContratoHistorial::where('empleado_id', $empleado->id)->exists()) {
                continue;
            }

            $nuevoContrato = ContratoHistorial::create([
                'empleado_id' => $empleado->id,
                'contrato_numero' => 1,
                'fecha_inicio' => $empleado->contrato_inicio ?? $empleado->fecha_ingreso,
                'fecha_fin' => $empleado->contrato_fin,
                'fecha_cese' => $empleado->fecha_cese,
                'tipo_contrato' => $empleado->tipo_contrato,
                'cargo' => $empleado->cargo?->nombre,
                'area' => $empleado->area?->nombre,
                'situacion' => $empleado->situacion_contractual === 'CESADO' ? 'CESADO' : 'VIGENTE',
                'motivo_cese' => $empleado->motivo_cese,
                'registrado_por' => auth()->id() ?? 1,
            ]);

            // Sincronizar sueldo por periodo
            $fechaInicioContrato = $empleado->contrato_inicio ?? $empleado->fecha_ingreso;
            if ($empleado->sueldo_base && $fechaInicioContrato) {
                EmpleadoSueldoPeriodo::sincronizarDesdeContrato(
                    $empleado->id,
                    (float) $empleado->sueldo_base,
                    $fechaInicioContrato,
                    $empleado->contrato_fin,
                    $nuevoContrato->id
                );
            }
            $count++;
        }

        return response()->json([
            'message' => "Se generó historial para {$count} empleados.",
            'count' => $count,
        ]);
    }
}
