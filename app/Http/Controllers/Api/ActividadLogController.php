<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActividadLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ActividadLogController extends Controller
{
    /**
     * Historial de actividad de USUARIOS.
     * GET /api/historial/usuarios?modulo=&accion=&user_id=&fecha_desde=&fecha_hasta=&buscar=&page=
     */
    public function usuarios(Request $request): JsonResponse
    {
        $query = ActividadLog::deUsuario()
            ->orderByDesc('created_at');

        $this->aplicarFiltros($query, $request);

        $logs = $query->paginate($request->input('per_page', 50));

        return response()->json($logs);
    }

    /**
     * Historial del SISTEMA (errores, warnings).
     * GET /api/historial/sistema?modulo=&nivel=&fecha_desde=&fecha_hasta=&buscar=&page=
     */
    public function sistema(Request $request): JsonResponse
    {
        $query = ActividadLog::deSistema()
            ->orderByDesc('created_at');

        $this->aplicarFiltros($query, $request);

        if ($nivel = $request->input('nivel')) {
            $query->deNivel($nivel);
        }

        $logs = $query->paginate($request->input('per_page', 50));

        return response()->json($logs);
    }

    /**
     * Módulos disponibles para filtros.
     */
    public function modulos(): JsonResponse
    {
        $modulos = ActividadLog::select('modulo')
            ->distinct()
            ->orderBy('modulo')
            ->pluck('modulo');

        return response()->json($modulos);
    }

    /**
     * Estadísticas rápidas para los headers.
     */
    public function estadisticas(): JsonResponse
    {
        $hoy = now()->startOfDay();

        return response()->json([
            'acciones_hoy'    => ActividadLog::deUsuario()->where('created_at', '>=', $hoy)->count(),
            'errores_hoy'     => ActividadLog::deSistema()->deNivel('error')->where('created_at', '>=', $hoy)->count(),
            'warnings_hoy'    => ActividadLog::deSistema()->deNivel('warning')->where('created_at', '>=', $hoy)->count(),
            'usuarios_activos_hoy' => ActividadLog::deUsuario()->where('created_at', '>=', $hoy)->distinct('user_id')->count('user_id'),
            'logins_hoy'      => ActividadLog::where('accion', 'login')->where('created_at', '>=', $hoy)->count(),
        ]);
    }

    /**
     * Detalle de un log específico.
     */
    public function show(ActividadLog $log): JsonResponse
    {
        return response()->json($log);
    }

    /**
     * Aplicar filtros comunes a la query.
     */
    private function aplicarFiltros($query, Request $request): void
    {
        if ($modulo = $request->input('modulo')) {
            $query->deModulo($modulo);
        }

        if ($accion = $request->input('accion')) {
            $query->where('accion', $accion);
        }

        if ($userId = $request->input('user_id')) {
            $query->where('user_id', $userId);
        }

        if ($desde = $request->input('fecha_desde')) {
            $query->whereDate('created_at', '>=', $desde);
        }

        if ($hasta = $request->input('fecha_hasta')) {
            $query->whereDate('created_at', '<=', $hasta);
        }

        if ($buscar = $request->input('buscar')) {
            $query->where(function ($q) use ($buscar) {
                $q->where('descripcion', 'LIKE', "%{$buscar}%")
                  ->orWhere('user_nombre', 'LIKE', "%{$buscar}%")
                  ->orWhere('modulo', 'LIKE', "%{$buscar}%");
            });
        }
    }
}
