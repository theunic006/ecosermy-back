<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Empleado;
use App\Models\EmpleadoCambio;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContratoDocumentoController extends Controller
{
    /**
     * Obtener datos completos del empleado para generar contrato
     */
    public function datosContrato(int $empleadoId): JsonResponse
    {
        $empleado = Empleado::with(['cargo', 'area', 'turno', 'sistemaPension', 'contratoUnidad'])
            ->findOrFail($empleadoId);

        return response()->json([
            'id' => $empleado->id,
            'codigo_trabajador' => $empleado->codigo_trabajador,
            'nombre_completo' => $empleado->apellidos . ' ' . $empleado->nombres,
            'apellidos' => $empleado->apellidos,
            'nombres' => $empleado->nombres,
            'dni' => $empleado->dni,
            'direccion' => $empleado->direccion ?? 'Sin dirección registrada',
            'pais' => $empleado->pais,
            'departamento' => $empleado->departamento,
            'provincia' => $empleado->provincia,
            'distrito' => $empleado->distrito,
            'cargo' => $empleado->cargo?->nombre ?? '-',
            'area' => $empleado->area?->nombre ?? '-',
            'unidad' => $empleado->unidad ?? '-',
            'turno' => $empleado->turno?->nombre ?? '-',
            'categoria' => $empleado->categoria ?? 'OBRERO',
            'sueldo_base' => (float) $empleado->sueldo_base,
            'bono_regular' => (float) $empleado->bono_regular,
            'tipo_contrato' => $empleado->tipo_contrato,
            'situacion_contractual' => $empleado->situacion_contractual,
            'fecha_ingreso' => $empleado->fecha_ingreso?->format('Y-m-d'),
            'contrato_inicio' => $empleado->contrato_inicio?->format('Y-m-d'),
            'contrato_fin' => $empleado->contrato_fin?->format('Y-m-d'),
            'fecha_nacimiento' => $empleado->fecha_nacimiento?->format('Y-m-d'),
            'sexo' => $empleado->sexo,
            'estado_civil' => $empleado->estado_civil,
            'celular' => $empleado->celular ?? '',
            'email' => $empleado->email ?? '',
            'contrato_unidad_id' => $empleado->contrato_unidad_id,
            'descripcion_contrato' => $empleado->contratoUnidad?->descripcion ?? '',
            'concepto' => $empleado->concepto ?? '',
        ]);
    }

    /**
     * Buscar empleados para generar contrato
     */
    public function buscarParaContrato(Request $request): JsonResponse
    {
        $termino = $request->input('q', '');

        if (strlen($termino) < 2) {
            return response()->json([]);
        }

        $empleados = Empleado::with(['cargo', 'area'])
            ->where(function ($q) use ($termino) {
                $q->where('apellidos', 'LIKE', "%{$termino}%")
                  ->orWhere('nombres', 'LIKE', "%{$termino}%")
                  ->orWhere('dni', 'LIKE', "%{$termino}%")
                  ->orWhere('codigo_trabajador', 'LIKE', "%{$termino}%");
            })
            ->limit(15)
            ->get()
            ->map(fn($e) => [
                'id' => $e->id,
                'codigo_trabajador' => $e->codigo_trabajador,
                'nombre_completo' => $e->apellidos . ', ' . $e->nombres,
                'dni' => $e->dni,
                'cargo' => $e->cargo?->nombre,
                'area' => $e->area?->nombre,
                'situacion' => $e->situacion_contractual,
            ]);

        return response()->json($empleados);
    }

    /**
     * Listar todos los cambios de personal (con filtros)
     */
    public function indexCambios(Request $request): JsonResponse
    {
        $user  = $request->user();
        $query = EmpleadoCambio::with([
            'empleado:id,codigo_trabajador,apellidos,nombres,dni,unidad',
            'modificador:id,name',
        ])->orderBy('created_at', 'desc');

        // Filtrar por unidades permitidas del usuario
        if ($user->unidad && count($user->unidad) > 0) {
            $query->whereHas('empleado', fn ($q) => $q->whereIn('unidad', $user->unidad));
        }

        if ($request->has('empleado_id')) {
            $query->where('empleado_id', $request->empleado_id);
        }

        if ($request->has('campo')) {
            $query->where('campo', $request->campo);
        }

        $cambios = $query->limit(500)->get();

        return response()->json($cambios);
    }

    /**
     * Cambios de un empleado específico
     */
    public function cambiosEmpleado(int $empleadoId): JsonResponse
    {
        $cambios = EmpleadoCambio::with('modificador:id,name')
            ->where('empleado_id', $empleadoId)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($cambios);
    }

    /**
     * Empleados con contrato próximo a vencer (dentro de X días, default 30)
     */
    public function contratosProximosVencer(Request $request): JsonResponse
    {
        $dias   = (int) $request->input('dias', 30);
        $hoy    = now()->toDateString();
        $limite = now()->addDays($dias)->toDateString();
        $user   = $request->user();

        $query = Empleado::with(['cargo', 'area'])
            ->where('situacion_contractual', '!=', 'CESADO')
            ->whereNotNull('contrato_fin')
            ->whereBetween('contrato_fin', [$hoy, $limite]);

        // Filtrar por unidades permitidas del usuario
        if ($user->unidad && count($user->unidad) > 0) {
            $query->whereIn('unidad', $user->unidad);
        }

        $empleados = $query->orderBy('contrato_fin', 'asc')
            ->get()
            ->map(function ($e) {
                // Buscar el contrato vigente actual en el historial
                $contratoActual = \App\Models\ContratoHistorial::where('empleado_id', $e->id)
                    ->where('situacion', 'VIGENTE')
                    ->orderBy('contrato_numero', 'desc')
                    ->first();

                return [
                    'id'                   => $e->id,
                    'codigo_trabajador'    => $e->codigo_trabajador,
                    'nombre_completo'      => $e->apellidos . ', ' . $e->nombres,
                    'apellidos'            => $e->apellidos,
                    'nombres'              => $e->nombres,
                    'dni'                  => $e->dni,
                    'cargo'                => $e->cargo?->nombre ?? '-',
                    'cargo_id'             => $e->cargo_id,
                    'area'                 => $e->area?->nombre ?? '-',
                    'area_id'              => $e->area_id,
                    'unidad'               => $e->unidad,
                    'categoria'            => $e->categoria ?? 'OBRERO',
                    'sueldo_base'          => (float) $e->sueldo_base,
                    'bono_regular'         => (float) $e->bono_regular,
                    'tipo_contrato'        => $e->tipo_contrato,
                    'situacion_contractual'=> $e->situacion_contractual,
                    'contrato_inicio'      => $e->contrato_inicio?->format('Y-m-d'),
                    'contrato_fin'         => $e->contrato_fin?->format('Y-m-d'),
                    'dias_restantes'       => (int) now()->startOfDay()->diffInDays($e->contrato_fin?->startOfDay()),
                    'concepto'             => $e->concepto,
                    'contrato_unidad_id'    => $e->contrato_unidad_id,
                    // Datos del proceso de contrato
                    'contrato_historial_id'     => $contratoActual?->id,
                    'estado_proceso'             => $contratoActual?->estado_proceso ?? 'borrador',
                    'documento_firmado_ruta'     => $contratoActual?->documento_firmado_ruta ? true : false,
                ];
            });

        return response()->json($empleados);
    }
}
