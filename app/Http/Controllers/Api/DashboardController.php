<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Empleado;
use App\Models\Area;
use App\Models\Planilla;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(): JsonResponse
    {
        $mesActual  = now()->month;
        $anioActual = now()->year;
        $meses = ['', 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];

        /* ───── Conteos generales ───── */
        $conteos = Empleado::query()
            ->selectRaw("
                SUM(CASE WHEN situacion_contractual = 'VIGENTE' THEN 1 ELSE 0 END) as vigentes,
                SUM(CASE WHEN situacion_contractual = 'CESADO'  THEN 1 ELSE 0 END) as cesados,
                COUNT(*) as total
            ")
            ->first();

        /* ───── Cesados en el mes actual ───── */
        $cesadosMes = Empleado::where('situacion_contractual', 'CESADO')
            ->whereMonth('fecha_cese', $mesActual)
            ->whereYear('fecha_cese', $anioActual)
            ->count();

        /* ───── Nuevos ingresados en el mes actual ───── */
        $nuevosMes = Empleado::vigentes()
            ->whereMonth('fecha_ingreso', $mesActual)
            ->whereYear('fecha_ingreso', $anioActual)
            ->count();

        /* ───── Contratos por vencer (próximos 30 días) ───── */
        $contratosPorVencer = Empleado::vigentes()
            ->whereNotNull('contrato_fin')
            ->whereBetween('contrato_fin', [now(), now()->addDays(30)])
            ->count();

        /* ───── Cumpleaños del mes ───── */
        $cumpleanios = Empleado::vigentes()
            ->whereMonth('fecha_nacimiento', $mesActual)
            ->orderByRaw('DAY(fecha_nacimiento)')
            ->get(['id', 'apellidos', 'nombres', 'fecha_nacimiento', 'cargo_id'])
            ->map(function ($e) {
                return [
                    'nombre'   => $e->apellidos . ', ' . $e->nombres,
                    'dia'      => $e->fecha_nacimiento->day,
                    'cargo'    => optional($e->cargo)->nombre ?? '-',
                ];
            });

        /* ───── Periodo actual (para empleado_extras) ───── */
        $periodoActual = DB::table('periodos')
            ->where('mes', $mesActual)
            ->where('anio', $anioActual)
            ->first();

        /* ───── Planillas disponibles (para selector de mes en tarjetas) ───── */
        $planillasDisponibles = Planilla::orderByDesc('anio')->orderByDesc('mes')
            ->get(['id', 'mes', 'anio', 'total_neto'])
            ->map(fn($p) => [
                'id'       => $p->id,
                'mes'      => $p->mes,
                'anio'     => $p->anio,
                'etiqueta' => $meses[$p->mes] . ' ' . $p->anio,
            ]);

        /* ───── Última planilla con detalles ───── */
        $ultimaPlanilla = Planilla::whereHas('detalles')
            ->orderByDesc('anio')->orderByDesc('mes')->first();
        $planillaIdInicial = $ultimaPlanilla?->id;

        /* ───── Personal por Unidad (neto_pagar de planilla_detalles, tipo ONP/AFP) ───── */
        $porUnidad = $planillaIdInicial ? $this->getUnidadData($planillaIdInicial) : [];

        /* ───── Personal por Cargo (vigentes, top 20) ───── */
        $porCargo = Empleado::vigentes()
            ->join('cargos', 'empleados.cargo_id', '=', 'cargos.id')
            ->selectRaw('cargos.nombre as nombre, COUNT(*) as cantidad')
            ->groupBy('cargos.nombre')
            ->orderByDesc('cantidad')
            ->limit(20)
            ->get()
            ->map(fn ($r) => ['nombre' => $r->nombre, 'cantidad' => (int) $r->cantidad]);

        /* ───── Personal por Categoría (OBRERO / EMPLEADO) ───── */
        $porCategoria = Empleado::vigentes()
            ->selectRaw("COALESCE(categoria, 'SIN CATEGORÍA') as nombre, COUNT(*) as cantidad")
            ->groupBy('categoria')
            ->orderByDesc('cantidad')
            ->get()
            ->map(fn ($r) => ['nombre' => $r->nombre, 'cantidad' => (int) $r->cantidad]);

        /* ───── Personal por Sexo ───── */
        $porSexo = Empleado::vigentes()
            ->selectRaw("COALESCE(sexo, 'NO DEFINIDO') as nombre, COUNT(*) as cantidad")
            ->groupBy('sexo')
            ->orderByDesc('cantidad')
            ->get()
            ->map(fn ($r) => ['nombre' => $r->nombre, 'cantidad' => (int) $r->cantidad]);

        /* ───── Personal por Tipo de Contrato ───── */
        $porTipoContrato = Empleado::vigentes()
            ->selectRaw("COALESCE(tipo_contrato, 'SIN TIPO') as nombre, COUNT(*) as cantidad")
            ->groupBy('tipo_contrato')
            ->orderByDesc('cantidad')
            ->get()
            ->map(fn ($r) => ['nombre' => $r->nombre, 'cantidad' => (int) $r->cantidad]);

        /* ───── Personal por Sistema de Pensión ───── */
        $porSistemaPension = Empleado::vigentes()
            ->leftJoin('sistemas_pensiones', 'empleados.sistema_pension_id', '=', 'sistemas_pensiones.id')
            ->selectRaw("COALESCE(sistemas_pensiones.nombre, 'SIN SISTEMA') as nombre, COUNT(*) as cantidad")
            ->groupBy('sistemas_pensiones.nombre')
            ->orderByDesc('cantidad')
            ->get()
            ->map(fn ($r) => ['nombre' => $r->nombre, 'cantidad' => (int) $r->cantidad]);

        /* ───── Planilla del mes actual ───── */
        $planillaMes = Planilla::where('mes', $mesActual)
            ->where('anio', $anioActual)
            ->first();

        $planillaResumen = $planillaMes ? [
            'estado'             => $planillaMes->estado,
            'total_trabajadores' => (int) $planillaMes->total_trabajadores,
            'total_ingresos'     => (float) $planillaMes->total_ingresos,
            'total_descuentos'   => (float) $planillaMes->total_descuentos,
            'total_neto'         => (float) $planillaMes->total_neto,
        ] : null;

        /* ───── Periodos disponibles (los que tienen empleado_extras) ───── */
        $periodosDisponibles = DB::table('empleado_extras as ee')
            ->join('periodos as p', 'ee.periodo_id', '=', 'p.id')
            ->selectRaw('p.id, p.mes, p.anio, COUNT(ee.id) as registros')
            ->groupBy('p.id', 'p.mes', 'p.anio')
            ->havingRaw('COUNT(ee.id) > 0')
            ->orderByDesc('p.anio')
            ->orderByDesc('p.mes')
            ->get()
            ->map(fn($r) => [
                'id'       => (int)$r->id,
                'mes'      => (int)$r->mes,
                'anio'     => (int)$r->anio,
                'etiqueta' => $meses[$r->mes] . ' ' . $r->anio,
            ]);

        /* ───── Ranking de leyendas por unidad (mes actual — datos iniciales) ───── */
        $rankingPeriodoId = $periodoActual?->id;
        if (!$rankingPeriodoId && $periodosDisponibles->isNotEmpty()) {
            $rankingPeriodoId = $periodosDisponibles->first()['id'];
        }
        $rankingLeyendas = $rankingPeriodoId ? $this->getRankingData($rankingPeriodoId) : [];

        /* ───── Cesados por mes (últimos 12 meses) ───── */
        $cesadosPorMes = DB::table('empleados')
            ->where('situacion_contractual', 'CESADO')
            ->whereNotNull('fecha_cese')
            ->where('fecha_cese', '>=', now()->subMonths(11)->startOfMonth())
            ->selectRaw("DATE_FORMAT(fecha_cese, '%Y-%m') as periodo, COUNT(*) as cantidad")
            ->groupBy(DB::raw("DATE_FORMAT(fecha_cese, '%Y-%m')"))
            ->orderBy('periodo')
            ->get()
            ->map(fn($r) => [
                'periodo'  => $r->periodo,
                'etiqueta' => $meses[(int)substr($r->periodo, 5, 2)] . ' ' . substr($r->periodo, 0, 4),
                'cantidad' => (int)$r->cantidad,
            ]);

        /* ───── Nuevos por mes (últimos 12 meses) ───── */
        $nuevosPorMes = DB::table('empleados')
            ->whereNotNull('fecha_ingreso')
            ->where('fecha_ingreso', '>=', now()->subMonths(11)->startOfMonth())
            ->selectRaw("DATE_FORMAT(fecha_ingreso, '%Y-%m') as periodo, COUNT(*) as cantidad")
            ->groupBy(DB::raw("DATE_FORMAT(fecha_ingreso, '%Y-%m')"))
            ->orderBy('periodo')
            ->get()
            ->map(fn($r) => [
                'periodo'  => $r->periodo,
                'etiqueta' => $meses[(int)substr($r->periodo, 5, 2)] . ' ' . substr($r->periodo, 0, 4),
                'cantidad' => (int)$r->cantidad,
            ]);

        /* ───── Evolución de planilla (últimos 12 meses) ───── */
        $evolucionPlanilla = Planilla::orderBy('anio')
            ->orderBy('mes')
            ->get()
            ->take(-12)
            ->values()
            ->map(fn ($p) => [
                'periodo'      => $meses[$p->mes] . ' ' . $p->anio,
                'total_neto'   => (float) $p->total_neto,
                'trabajadores' => (int) $p->total_trabajadores,
            ]);

        /* ───── Respuesta ───── */
        return response()->json([
            'total_vigentes'        => (int) $conteos->vigentes,
            'total_cesados'         => (int) $conteos->cesados,
            'total_empleados'       => (int) $conteos->total,
            'cesados_mes'           => $cesadosMes,
            'nuevos_mes'            => $nuevosMes,
            'contratos_por_vencer'  => $contratosPorVencer,
            'cumpleanios'           => $cumpleanios,
            'por_unidad'             => $porUnidad,
            'planillas_disponibles'  => $planillasDisponibles,
            'planilla_id_unidad'     => $planillaIdInicial,
            'por_cargo'              => $porCargo,
            'por_categoria'         => $porCategoria,
            'por_sexo'              => $porSexo,
            'por_tipo_contrato'     => $porTipoContrato,
            'por_sistema_pension'   => $porSistemaPension,
            'planilla_resumen'      => $planillaResumen,
            'evolucion_planilla'    => $evolucionPlanilla,
            'ranking_leyendas'       => $rankingLeyendas,
            'periodos_disponibles'   => $periodosDisponibles,
            'ranking_periodo_id'     => $rankingPeriodoId,
            'cesados_por_mes'        => $cesadosPorMes,
            'nuevos_por_mes'         => $nuevosPorMes,
            'mes_actual'             => $mesActual,
            'anio_actual'            => $anioActual,
        ]);
    }

    /**
     * Endpoint para obtener datos por unidad de una planilla específica.
     */
    public function porUnidad(): JsonResponse
    {
        $planillaId = request()->input('planilla_id');
        if (!$planillaId) {
            return response()->json(['data' => []], 200);
        }
        return response()->json(['data' => $this->getUnidadData((int)$planillaId)]);
    }

    /**
     * Helper: datos de personal por unidad usando neto_pagar de planilla_detalles.
     */
    private function getUnidadData(int $planillaId): array
    {
        return DB::table('planilla_detalles as pd')
            ->join('empleados as e', 'pd.empleado_id', '=', 'e.id')
            ->leftJoin('sistemas_pensiones as sp', 'e.sistema_pension_id', '=', 'sp.id')
            ->where('pd.planilla_id', $planillaId)
            ->selectRaw("
                COALESCE(e.unidad, 'SIN UNIDAD') as nombre,
                COUNT(DISTINCT e.id) as cantidad,
                COALESCE(SUM(pd.neto_pagar), 0) as total_pagado,
                SUM(CASE WHEN sp.tipo = 'ONP' THEN 1 ELSE 0 END) as onp,
                SUM(CASE WHEN sp.tipo = 'AFP' THEN 1 ELSE 0 END) as afp
            ")
            ->groupBy('e.unidad')
            ->orderByDesc('cantidad')
            ->get()
            ->map(fn($r) => [
                'nombre'       => $r->nombre,
                'cantidad'     => (int)$r->cantidad,
                'total_pagado' => (float)$r->total_pagado,
                'onp'          => (int)$r->onp,
                'afp'          => (int)$r->afp,
            ])
            ->toArray();
    }

    /**
     * Endpoint separado para obtener ranking de leyendas por periodo.
     */
    public function rankingLeyendas(): JsonResponse
    {
        $periodoId = request()->input('periodo_id');
        if (!$periodoId) {
            return response()->json(['data' => []], 200);
        }

        return response()->json(['data' => $this->getRankingData((int)$periodoId)]);
    }

    /**
     * Helper: ranking de leyendas con días y personas.
     */
    private function getRankingData(int $periodoId): array
    {
        return DB::table('empleado_extras as ee')
            ->join('empleados as e', 'ee.empleado_id', '=', 'e.id')
            ->where('ee.periodo_id', $periodoId)
            ->selectRaw("
                COALESCE(e.unidad, 'SIN UNIDAD') as unidad,
                COALESCE(SUM(ee.v),0)  as v_dias,
                SUM(CASE WHEN ee.v  > 0 THEN 1 ELSE 0 END) as v_personas,
                COALESCE(SUM(ee.p),0)  as p_dias,
                SUM(CASE WHEN ee.p  > 0 THEN 1 ELSE 0 END) as p_personas,
                COALESCE(SUM(ee.r),0)  as r_dias,
                SUM(CASE WHEN ee.r  > 0 THEN 1 ELSE 0 END) as r_personas,
                COALESCE(SUM(ee.f),0)  as f_dias,
                SUM(CASE WHEN ee.f  > 0 THEN 1 ELSE 0 END) as f_personas,
                COALESCE(SUM(ee.dm),0) as dm_dias,
                SUM(CASE WHEN ee.dm > 0 THEN 1 ELSE 0 END) as dm_personas
            ")
            ->groupBy('e.unidad')
            ->orderBy('unidad')
            ->get()
            ->map(fn($r) => [
                'unidad'      => $r->unidad,
                'v_dias'      => (int)$r->v_dias,
                'v_personas'  => (int)$r->v_personas,
                'p_dias'      => (int)$r->p_dias,
                'p_personas'  => (int)$r->p_personas,
                'r_dias'      => (int)$r->r_dias,
                'r_personas'  => (int)$r->r_personas,
                'f_dias'      => (int)$r->f_dias,
                'f_personas'  => (int)$r->f_personas,
                'dm_dias'     => (int)$r->dm_dias,
                'dm_personas' => (int)$r->dm_personas,
            ])
            ->toArray();
    }

    /**
     * Top 10 empleados con más amonestaciones.
     */
    public function rankingAmonestaciones(): JsonResponse
    {
        $anio = request()->input('anio');
        $mes  = request()->input('mes');

        $query = DB::table('amonestaciones as a')
            ->join('empleados as e', 'a.empleado_id', '=', 'e.id')
            ->leftJoin('areas as ar', 'e.area_id', '=', 'ar.id')
            ->leftJoin('cargos as c', 'e.cargo_id', '=', 'c.id')
            ->selectRaw("
                e.id as empleado_id,
                CONCAT(e.apellidos, ', ', e.nombres) as nombre,
                e.codigo_trabajador as codigo,
                COALESCE(ar.nombre, '—') as area,
                COALESCE(c.nombre, '—') as cargo,
                COUNT(*) as total,
                SUM(CASE WHEN a.tipo = 'VERBAL'     THEN 1 ELSE 0 END) as verbal,
                SUM(CASE WHEN a.tipo = 'ESCRITA'    THEN 1 ELSE 0 END) as escrita,
                SUM(CASE WHEN a.tipo = 'SUSPENSION' THEN 1 ELSE 0 END) as suspension,
                SUM(CASE WHEN a.tipo = 'OTROS'      THEN 1 ELSE 0 END) as otros
            ")
            ->groupBy('e.id', 'e.apellidos', 'e.nombres', 'e.codigo_trabajador', 'ar.nombre', 'c.nombre');

        if ($anio) {
            $query->whereYear('a.fecha', (int)$anio);
        }
        if ($mes) {
            $query->whereMonth('a.fecha', (int)$mes);
        }

        $rows = $query
            ->orderByDesc('total')
            ->limit(10)
            ->get()
            ->map(fn($r) => [
                'nombre'     => $r->nombre,
                'codigo'     => $r->codigo,
                'area'       => $r->area,
                'cargo'      => $r->cargo,
                'total'      => (int)$r->total,
                'verbal'     => (int)$r->verbal,
                'escrita'    => (int)$r->escrita,
                'suspension' => (int)$r->suspension,
                'otros'      => (int)$r->otros,
            ])
            ->toArray();

        // Años disponibles en la tabla amonestaciones
        $aniosDisponibles = DB::table('amonestaciones')
            ->selectRaw('YEAR(fecha) as anio')
            ->whereNotNull('fecha')
            ->groupBy('anio')
            ->orderByDesc('anio')
            ->pluck('anio');

        return response()->json(['data' => $rows, 'anios' => $aniosDisponibles]);
    }
}
