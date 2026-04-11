<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\EmpleadoRequest;
use App\Models\ContratoHistorial;
use App\Models\Empleado;
use App\Models\EmpleadoCeseHistorial;
use App\Exports\PlantillaEmpleadosExport;
use App\Imports\EmpleadosImport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class EmpleadoController extends Controller
{
    public function directorio(): JsonResponse
    {
        $empleados = Empleado::vigentes()
            ->orderBy('apellidos')
            ->get()
            ->map(fn($e) => [
                'id' => $e->id,
                'apellidos' => $e->apellidos,
                'nombres'   => $e->nombres,
                'dni'       => $e->dni,
                'celular'   => $e->celular,
                'unidad'    => $e->unidad,
            ]);

        return response()->json($empleados);
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Empleado::with(['cargo', 'area', 'turno', 'sistemaPension', 'descuentosJudiciales', 'contratoUnidad'])
            ->withCount('contratosHistorial')
            ->orderBy('apellidos');

        if ($user->unidad && count($user->unidad) > 0) {
            $query->whereIn('unidad', $user->unidad);
        }

        return response()->json($query->get());
    }

    public function store(EmpleadoRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['codigo_trabajador'] = Empleado::generarCodigo();

        // Auto-setear val_asig_familiar según tiene_asignacion_familiar
        if (!empty($data['tiene_asignacion_familiar'])) {
            $data['val_asig_familiar'] = $data['val_asig_familiar'] ?? 113;
        } else {
            $data['val_asig_familiar'] = 0;
        }

        // Auto-setear val_essalud_vida según essalud_vida
        $data['val_essalud_vida'] = !empty($data['essalud_vida']) ? 5.00 : 0;

        $empleado = Empleado::create($data);

        // Registrar automáticamente en contratos_historial
        ContratoHistorial::create([
            'empleado_id'      => $empleado->id,
            'contrato_numero'  => 1,
            'fecha_inicio'     => $empleado->contrato_inicio ?? $empleado->fecha_ingreso,
            'fecha_fin'        => $empleado->contrato_fin,
            'fecha_cese'       => null,
            'tipo_contrato'    => $empleado->tipo_contrato,
            'cargo'            => $empleado->cargo?->nombre,
            'area'             => $empleado->area?->nombre,
            'sueldo'           => $empleado->sueldo_base,
            'situacion'        => 'VIGENTE',
            'observaciones'    => 'Registro inicial de contrato',
            'registrado_por'   => auth()->id(),
        ]);

        return response()->json($empleado->load(['cargo', 'area', 'turno', 'sistemaPension', 'descuentosJudiciales', 'contratoUnidad']), 201);
    }

    public function show(Empleado $empleado): JsonResponse
    {
        return response()->json($empleado->load(['cargo', 'area', 'turno', 'sistemaPension', 'descuentosJudiciales', 'contratoUnidad']));
    }

    public function update(EmpleadoRequest $request, Empleado $empleado): JsonResponse
    {
        $data = $request->validated();

        // Auto-setear val_asig_familiar según tiene_asignacion_familiar
        if (!empty($data['tiene_asignacion_familiar'])) {
            $data['val_asig_familiar'] = $data['val_asig_familiar'] ?? 113;
        } else {
            $data['val_asig_familiar'] = 0;
        }

        // Auto-setear val_essalud_vida según essalud_vida
        $data['val_essalud_vida'] = !empty($data['essalud_vida']) ? 5.00 : 0;

        // ── Detectar cambio de situación contractual (reactivación de cese) ──
        $situacionAnterior = $empleado->situacion_contractual;
        $situacionNueva = $data['situacion_contractual'] ?? $situacionAnterior;

        if ($situacionAnterior === 'CESADO' && $situacionNueva !== 'CESADO') {
            // Registrar reactivación en el historial
            EmpleadoCeseHistorial::create([
                'empleado_id'          => $empleado->id,
                'accion'               => 'REACTIVACION',
                'fecha_cese'           => $empleado->fecha_cese,
                'motivo_cese'          => $empleado->motivo_cese,
                'fecha_reactivacion'   => now()->toDateString(),
                'motivo_reactivacion'  => 'Reactivación desde gestión de personal',
                'situacion_anterior'   => $situacionAnterior,
                'situacion_nueva'      => $situacionNueva,
                'registrado_por'       => auth()->id(),
            ]);

            // Limpiar campos de cese
            $data['fecha_cese'] = null;
            $data['motivo_cese'] = null;

            // Reabrir contrato en contratos_historial si el último estaba cesado
            $ultimoContrato = ContratoHistorial::where('empleado_id', $empleado->id)
                ->where('situacion', 'CESADO')
                ->orderBy('contrato_numero', 'desc')
                ->first();

            if ($ultimoContrato) {
                $ultimoContrato->update([
                    'situacion'   => 'VIGENTE',
                    'fecha_cese'  => null,
                    'motivo_cese' => null,
                ]);
            }
        }
        // ─────────────────────────────────────────────────────────────────

        $empleado->update($data);
        $empleado->load(['cargo', 'area']);

        // ── Sincronizar contratos_historial ──────────────────────────────
        // Buscar el contrato que CUBRE HOY (fecha_inicio ≤ hoy ≤ fecha_fin).
        // Si hay un contrato futuro (ej: abril) NO se toca — ya tiene sus propios datos.
        $hoy = now()->toDateString();
        $contratoActivo = ContratoHistorial::where('empleado_id', $empleado->id)
            ->where('situacion', 'VIGENTE')
            ->where('fecha_inicio', '<=', $hoy)
            ->where(function ($q) use ($hoy) {
                $q->where('fecha_fin', '>=', $hoy)
                  ->orWhereNull('fecha_fin');
            })
            ->orderBy('fecha_inicio', 'desc')
            ->first();

        if ($contratoActivo) {
            $contratoActivo->update([
                'sueldo'        => $empleado->sueldo_base,
                'cargo'         => $empleado->cargo?->nombre,
                'area'          => $empleado->area?->nombre,
                'tipo_contrato' => $empleado->tipo_contrato,
            ]);
        }
        // ─────────────────────────────────────────────────────────────────

        return response()->json($empleado->load(['cargo', 'area', 'turno', 'sistemaPension', 'descuentosJudiciales', 'contratoUnidad']));
    }

    public function updateConcepto(Request $request, Empleado $empleado): JsonResponse
    {
        $request->validate([
            'concepto' => 'nullable|string|max:200',
        ]);
        $empleado->update(['concepto' => $request->input('concepto')]);
        return response()->json(['concepto' => $empleado->concepto]);
    }

    public function updateContratoUnidad(Request $request, Empleado $empleado): JsonResponse
    {
        $request->validate([
            'contrato_unidad_id' => 'nullable|exists:contratos_unidad,id',
        ]);
        $empleado->update(['contrato_unidad_id' => $request->input('contrato_unidad_id')]);
        return response()->json(['contrato_unidad_id' => $empleado->contrato_unidad_id]);
    }

    public function destroy(Empleado $empleado): JsonResponse
    {
        // No eliminar: cambiar estado a inactivo
        $empleado->update(['estado' => 'inactivo']);
        return response()->json(['message' => 'Empleado marcado como inactivo', 'empleado' => $empleado]);
    }

    public function reactivar(Empleado $empleado): JsonResponse
    {
        $empleado->update(['estado' => 'activo']);
        return response()->json(['message' => 'Empleado reactivado', 'empleado' => $empleado]);
    }

    public function inactivos(Request $request): JsonResponse
    {
        $user  = $request->user();
        $query = Empleado::with(['cargo', 'area'])
            ->where('estado', 'inactivo')
            ->orderBy('apellidos');

        if ($user->unidad && count($user->unidad) > 0) {
            $query->whereIn('unidad', $user->unidad);
        }

        return response()->json($query->get());
    }

    public function vigentes(): JsonResponse
    {
        $empleados = Empleado::with(['cargo', 'area', 'turno'])
            ->whereIn('situacion_contractual', ['VIGENTE', 'NUEVO'])
            ->orderBy('apellidos')
            ->get();
        return response()->json($empleados);
    }

    public function vigentesSctr(): JsonResponse
    {
        $empleados = Empleado::with(['cargo', 'area', 'turno'])
            ->orderBy('apellidos')
            ->get();

        return response()->json($empleados);
    }

    public function cesados(Request $request): JsonResponse
    {
        $query = Empleado::with(['cargo', 'area'])
            ->withCount(['contratosHistorial', 'historialCeses'])
            ->where('situacion_contractual', 'CESADO')
            ->orderBy('fecha_cese', 'desc');

        return response()->json($query->get());
    }

    public function cesadosPorMes(): JsonResponse
    {
        $datos = Empleado::selectRaw(
                'YEAR(fecha_cese) as anio, MONTH(fecha_cese) as mes, COUNT(*) as total'
            )
            ->where('situacion_contractual', 'CESADO')
            ->whereNotNull('fecha_cese')
            ->groupBy('anio', 'mes')
            ->orderBy('anio', 'desc')
            ->orderBy('mes', 'desc')
            ->get();

        return response()->json($datos);
    }

    public function buscar(string $termino): JsonResponse
    {
        $empleados = Empleado::with(['cargo', 'area'])
            ->buscar($termino)
            ->limit(20)
            ->get();
        return response()->json($empleados);
    }

    public function cesar(Request $request, Empleado $empleado): JsonResponse
    {
        $fechaCese  = $request->input('fecha_cese', now()->toDateString());
        $motivoCese = $request->input('motivo_cese', null);
        $situacionAnterior = $empleado->situacion_contractual;

        // 1. Actualizar empleado
        $empleado->update([
            'situacion_contractual' => 'CESADO',
            'fecha_cese'            => $fechaCese,
            'motivo_cese'           => $motivoCese,
        ]);

        // 2. Registrar en historial de ceses
        EmpleadoCeseHistorial::create([
            'empleado_id'        => $empleado->id,
            'accion'             => 'CESE',
            'fecha_cese'         => $fechaCese,
            'motivo_cese'        => $motivoCese,
            'situacion_anterior' => $situacionAnterior,
            'situacion_nueva'    => 'CESADO',
            'registrado_por'     => auth()->id(),
        ]);

        // 3. Sincronizar contratos_historial: cerrar el contrato vigente actual
        $contratoVigente = ContratoHistorial::where('empleado_id', $empleado->id)
            ->where('situacion', 'VIGENTE')
            ->orderBy('contrato_numero', 'desc')
            ->first();

        if ($contratoVigente) {
            $contratoVigente->update([
                'situacion'   => 'CESADO',
                'fecha_cese'  => $fechaCese,
                'motivo_cese' => $motivoCese ?? 'Cese registrado',
            ]);
        }

        return response()->json($empleado->fresh()->load(['cargo', 'area']));
    }

    /**
     * Obtener historial de ceses/reactivaciones de un empleado
     */
    public function historialCeses(Empleado $empleado): JsonResponse
    {
        $historial = EmpleadoCeseHistorial::where('empleado_id', $empleado->id)
            ->with('registradoPor:id,name')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($historial);
    }

    public function amonestacion(Request $request, Empleado $empleado): JsonResponse
    {
        $request->validate([
            'tipo_amonestacion'   => 'required|string|max:50',
            'motivo_amonestacion' => 'required|string',
            'fecha_amonestacion'  => 'required|date',
        ]);
        $empleado->update([
            'tipo_amonestacion'   => $request->input('tipo_amonestacion'),
            'motivo_amonestacion' => $request->input('motivo_amonestacion'),
            'fecha_amonestacion'  => $request->input('fecha_amonestacion'),
        ]);
        return response()->json($empleado);
    }

    public function descargarPlantilla()
    {
        return Excel::download(new PlantillaEmpleadosExport, 'plantilla_empleados.xlsx');
    }

    public function importar(Request $request): JsonResponse
    {
        $request->validate([
            'archivo' => 'required|file|mimes:xlsx,xls|max:5120',
        ]);

        try {
            $import = new EmpleadosImport();
            Excel::import($import, $request->file('archivo'));

            return response()->json([
                'message' => "Importación completada: {$import->importados} empleados importados.",
                'importados' => $import->importados,
                'errores' => $import->errores,
                'total_errores' => count($import->errores),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error al procesar el archivo: ' . $e->getMessage(),
            ], 422);
        }
    }
}
