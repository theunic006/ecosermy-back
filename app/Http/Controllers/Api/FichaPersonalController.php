<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Empleado;
use App\Models\Asistencia;
use App\Models\EmpleadoExtra;
use App\Models\Planilla;
use App\Models\PlanillaDetalle;
use App\Models\Periodo;
use App\Models\Amonestacion;
use App\Models\ContratoHistorial;
use App\Models\VacacionesControl;
use App\Models\HistorialLaboralPrevio;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;

class FichaPersonalController extends Controller
{
    /**
     * Ficha completa del empleado: datos personales, tareo histórico,
     * resumen de asistencias, planillas, amonestaciones, contratos, vacaciones.
     */
    public function show(int $empleadoId): JsonResponse
    {
        $empleado = Empleado::with([
            'cargo', 'area', 'turno', 'sistemaPension',
            'descuentosJudiciales', 'contratoUnidad',
        ])->findOrFail($empleadoId);

        // ── Antigüedad ──
        $fechaIngreso = Carbon::parse($empleado->fecha_ingreso);
        $hoy = Carbon::today();
        $diffActual = $fechaIngreso->diff($hoy);

        $historialPrevio = HistorialLaboralPrevio::where('empleado_id', $empleadoId)
            ->where('reconocer_antiguedad', true)->get();
        $prevAnios = $historialPrevio->sum('anios');
        $prevMeses = $historialPrevio->sum('meses');
        $prevDias  = $historialPrevio->sum('dias');
        $prevMeses += intdiv($prevDias, 30);  $prevDias  = $prevDias % 30;
        $prevAnios += intdiv($prevMeses, 12);  $prevMeses = $prevMeses % 12;

        $totalDias   = $diffActual->days + ($prevAnios * 365 + $prevMeses * 30 + $prevDias);
        $totalAnios  = intdiv($totalDias, 365);
        $residuo     = $totalDias % 365;
        $totalMeses  = intdiv($residuo, 30);
        $totalDiasR  = $residuo % 30;

        // ── Tareo Histórico (meses con registros) ──
        $extras = EmpleadoExtra::where('empleado_id', $empleadoId)
            ->join('periodos', 'empleado_extras.periodo_id', '=', 'periodos.id')
            ->select(
                'periodos.mes', 'periodos.anio',
                'empleado_extras.*'
            )
            ->orderBy('periodos.anio')
            ->orderBy('periodos.mes')
            ->get();

        $tareoHistorico = $extras->map(function ($e) use ($empleadoId) {
            // Obtener asistencias de ese mes para contar tipos
            $asistencias = Asistencia::where('empleado_id', $empleadoId)
                ->where('periodo_id', $e->periodo_id)
                ->get();

            return [
                'mes'   => $e->mes,
                'anio'  => $e->anio,
                'td'    => $e->td ?? 0,
                'tn'    => $e->tn ?? 0,
                'medio_dia' => $e->medio_dia ?? 0,
                'dl'    => $e->dl ?? 0,
                'ls'    => $e->ls ?? 0,
                'lt'    => $e->lt ?? 0,
                'dm'    => $e->dm ?? 0,
                'v'     => $e->v ?? 0,
                'lfa'   => $e->lfa ?? 0,
                'lp'    => $e->lp ?? 0,
                'lm'    => $e->lm ?? 0,
                'lf'    => $e->lf ?? 0,
                'tf'    => $e->tf ?? 0,
                'p'     => $e->p ?? 0,
                'r'     => $e->r ?? 0,
                'lsg'   => $e->lsg ?? 0,
                'f'     => $e->f ?? 0,
                'su'    => $e->su ?? 0,
                'dias'  => $e->dias ?? 0,
                'total_dias' => $e->total_dias ?? 0,
                'bono'  => $e->bono ?? 0,
                'viaticos' => $e->viaticos ?? 0,
                'alimentacion' => $e->alimentacion ?? 0,
                'hora_extra_total' => $e->hora_extra_total ?? 0,
                'otros_descuentos' => $e->otros_descuentos ?? 0,
            ];
        });

        // ── Resumen acumulado de tareo ──
        $resumenTareo = [
            'total_td'   => $extras->sum('td'),
            'total_tn'   => $extras->sum('tn'),
            'total_dl'   => $extras->sum('dl'),
            'total_lt'   => $extras->sum('lt'),
            'total_dm'   => $extras->sum('dm'),
            'total_v'    => $extras->sum('v'),
            'total_f'    => $extras->sum('f'),
            'total_p'    => $extras->sum('p'),
            'total_su'   => $extras->sum('su'),
            'total_lf'   => $extras->sum('lf'),
            'total_lp'   => $extras->sum('lp'),
            'total_lm'   => $extras->sum('lm'),
            'total_lfa'  => $extras->sum('lfa'),
            'total_ls'   => $extras->sum('ls'),
            'total_lsg'  => $extras->sum('lsg'),
            'total_r'    => $extras->sum('r'),
            'total_tf'   => $extras->sum('tf'),
            'total_medio_dia' => $extras->sum('medio_dia'),
            'total_dias_trabajados' => $extras->sum('total_dias'),
            'meses_tareados' => $extras->count(),
        ];

        // ── Planillas históricas ──
        $planillaDetalles = PlanillaDetalle::where('empleado_id', $empleadoId)
            ->join('planillas', 'planilla_detalles.planilla_id', '=', 'planillas.id')
            ->select(
                'planillas.mes', 'planillas.anio', 'planillas.estado as planilla_estado',
                'planilla_detalles.dias_trabajados', 'planilla_detalles.total_ingresos',
                'planilla_detalles.total_descuentos', 'planilla_detalles.neto_pagar',
                'planilla_detalles.remuneracion_basica', 'planilla_detalles.asignacion_familiar',
                'planilla_detalles.bonos', 'planilla_detalles.bono_regular',
                'planilla_detalles.viaticos', 'planilla_detalles.alimentacion',
                'planilla_detalles.monto_horas_extra',
                'planilla_detalles.descuento_onp', 'planilla_detalles.descuento_afp_total',
                'planilla_detalles.quinta_categoria', 'planilla_detalles.adelantos',
                'planilla_detalles.judicial', 'planilla_detalles.essalud'
            )
            ->orderBy('planillas.anio')
            ->orderBy('planillas.mes')
            ->get();

        $resumenPlanilla = [
            'total_ingresos_acumulado'   => $planillaDetalles->sum('total_ingresos'),
            'total_descuentos_acumulado' => $planillaDetalles->sum('total_descuentos'),
            'total_neto_acumulado'       => $planillaDetalles->sum('neto_pagar'),
            'meses_en_planilla'          => $planillaDetalles->count(),
        ];

        // ── Amonestaciones ──
        $amonestaciones = Amonestacion::where('empleado_id', $empleadoId)
            ->orderBy('fecha', 'desc')
            ->get(['id', 'tipo', 'motivo', 'fecha']);

        // ── Contratos historial ──
        $contratos = ContratoHistorial::where('empleado_id', $empleadoId)
            ->orderBy('contrato_numero', 'desc')
            ->get(['id', 'contrato_numero', 'fecha_inicio', 'fecha_fin', 'fecha_cese',
                    'tipo_contrato', 'cargo', 'area', 'sueldo', 'situacion', 'observaciones']);

        // ── Vacaciones ──
        $vacaciones = VacacionesControl::where('empleado_id', $empleadoId)
            ->orderBy('anio_laboral')
            ->get();
        $vacPendientes = $vacaciones->sum('dias_pendientes');

        return response()->json([
            'empleado' => $empleado,
            'antiguedad' => [
                'empresa' => [
                    'anios' => $diffActual->y,
                    'meses' => $diffActual->m,
                    'dias'  => $diffActual->d,
                ],
                'previa' => [
                    'anios' => $prevAnios,
                    'meses' => $prevMeses,
                    'dias'  => $prevDias,
                ],
                'total' => [
                    'anios' => $totalAnios,
                    'meses' => $totalMeses,
                    'dias'  => $totalDiasR,
                ],
            ],
            'tareo_historico' => $tareoHistorico,
            'resumen_tareo'   => $resumenTareo,
            'planilla_historico' => $planillaDetalles,
            'resumen_planilla'   => $resumenPlanilla,
            'amonestaciones'    => $amonestaciones,
            'contratos'         => $contratos,
            'vacaciones' => [
                'periodos'      => $vacaciones,
                'dias_pendientes' => $vacPendientes,
            ],
        ]);
    }
}
