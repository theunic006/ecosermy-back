<?php

namespace App\Services;

use App\Models\Configuracion;
use App\Models\Empleado;
use App\Models\EmpleadoExtra;
use App\Models\Planilla;
use App\Models\PlanillaDetalle;
use App\Models\VacacionesCobro;

class BoletaService
{
    /**
     * Generar datos para boleta de pago
     */
    public function generarBoleta(int $empleado_id, int $mes, int $anio): array
    {
        $empleado = Empleado::with(['cargo', 'area', 'turno', 'sistemaPension'])->findOrFail($empleado_id);

        $planilla = Planilla::where('mes', $mes)->where('anio', $anio)->firstOrFail();
        $detalle = PlanillaDetalle::where('planilla_id', $planilla->id)
            ->where('empleado_id', $empleado_id)
            ->firstOrFail();

        $empleadoExtra = EmpleadoExtra::where('empleado_id', $empleado_id)
            ->where('periodo_id', $planilla->periodo_id)
            ->first();

        // ── Sueldo histórico del período (guardado al calcular planilla) ──────
        $sueldoDelPeriodo = (float) ($detalle->sueldo_base ?? $empleado->sueldo_base);

        // ── Jornal diario ──────────────────────────────────────────────────────
        $jornal = $sueldoDelPeriodo / 30;

        // ── Conteos desde empleado_extras ──────────────────────────────────────
        $cntLT      = (int) ($empleadoExtra->lt       ?? 0); // TRABAJO DÍA LIBRE
        $cntTF      = (int) ($empleadoExtra->tf       ?? 0); // TRABAJO DÍA FERIADO
        $cntMedioDia= (int) ($empleadoExtra->medio_dia ?? 0); // TRABAJO MEDIO DÍA
        $cntP       = (int) ($empleadoExtra->p        ?? 0); // DÍAS NO TRABAJADOS (permisos)
        $cntR       = (int) ($empleadoExtra->r        ?? 0); // DÍAS NO TRABAJADOS (reducciones)
        $cntF       = (int) ($empleadoExtra->f        ?? 0); // FALTAS
        $cntSU      = (int) ($empleadoExtra->su       ?? 0); // SUSPENSIONES
        $cntV       = (int) ($empleadoExtra->v        ?? 0); // VACACIONES
        $redondeo   = (float) ($empleadoExtra->redondeo ?? 30);

        // ── Montos calculados desde conteos ───────────────────────────────────
        // LT = trabajo día libre: paga 1.5 jornales completos (el total, no solo el extra)
        $montoLT      = round($cntLT       * $jornal * 1.5, 2);
        // TF = trabajo día feriado: paga doble (1 día TF = 2 jornales)
        $montoTF      = round($cntTF       * $jornal * 2,   2);
        // MEDIO DÍA = ya está reflejado en el redondeo, no se muestra como ingreso aparte
        $montoMedioDia = 0;
        // ── Jornal Básico = sueldo completo (30 días) ─────────────────────────
        // Se muestra el sueldo íntegro; la reducción por días no trabajados
        // (P, R, medio día, etc.) aparece como descuento "DÍAS NO TRABAJADOS".
        $remBasicaDisplay = $sueldoDelPeriodo;

        // ── Días no trabajados = diferencia entre sueldo íntegro y la
        //    remuneración básica proporcional que calculó PlanillaService.
        $descDiasNoTrab = max(0, round(
            $sueldoDelPeriodo - (float) ($detalle->remuneracion_basica ?? 0), 2
        ));

        // Faltas y suspensiones: usar los montos calculados por PlanillaService
        $descFaltas       = (float) ($detalle->descuento_faltas ?? 0);
        $descSuspensiones = (float) ($detalle->descuento_suspensiones ?? 0);

        // ── Vacaciones Pagadas (cobro de vacaciones del período) ───────────────
        $diasVacPagadas = (int) VacacionesCobro::where('empleado_id', $empleado_id)
            ->where('periodo_id', $planilla->periodo_id)
            ->sum('dias');
        $montoVacPagadas = round($diasVacPagadas * $jornal, 2);

        $meses = [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo',
            4 => 'Abril', 5 => 'Mayo', 6 => 'Junio',
            7 => 'Julio', 8 => 'Agosto', 9 => 'Septiembre',
            10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
        ];

        return [
            'empresa' => [
                'nombre' => 'ECOSERMY S.A.C.',
                'ruc' => Configuracion::obtener('ruc_empresa', ''),
                'direccion' => Configuracion::obtener('direccion_empresa', ''),
            ],
            'periodo' => [
                'texto' => $meses[$mes] . ' ' . $anio,
                'mes' => $mes,
                'anio' => $anio,
            ],
            'empleado' => [
                'codigo' => $empleado->codigo_trabajador,
                'nombre_completo' => $empleado->nombre_completo,
                'nombres' => $empleado->nombres,
                'apellidos' => $empleado->apellidos,
                'dni' => $empleado->dni,
                'cargo' => $empleado->cargo->nombre ?? '',
                'area' => $empleado->area->nombre ?? '',
                'unidad' => $empleado->unidad ?? '',
                'categoria' => $empleado->categoria ?? '',
                'sueldo_base' => $sueldoDelPeriodo,
                'fecha_ingreso' => $empleado->fecha_ingreso ? $empleado->fecha_ingreso->format('d/m/Y') : '',
                'situacion' => $empleado->situacion_contractual ?? 'ACTIVO',
                'direccion' => $empleado->direccion ?? '',
                'sistema_pensiones' => $empleado->sistemaPension->nombre ?? '',
                'cuspp' => $empleado->cuspp ?? '',
                'banco' => $empleado->banco ?? '',
                'cuenta_bancaria' => $empleado->cuenta_bancaria ?? '',
                'celular' => $empleado->celular ?? '',
                'email'   => $empleado->email ?? '',
            ],
            'ingresos' => [
                ['concepto' => 'REMUNERACIÓN O JORNAL BÁSICO', 'monto' => $remBasicaDisplay],
                ['concepto' => 'REMUNERACIÓN VACACIONAL',      'monto' => $detalle->monto_vacaciones],
                ['concepto' => 'VACACIONES PAGADAS',            'monto' => $montoVacPagadas],
                ['concepto' => 'ASIGNACIÓN FAMILIAR',          'monto' => $detalle->asignacion_familiar],
                ['concepto' => 'TRABAJO DÍA FERIADO',          'monto' => $montoTF],
                ['concepto' => 'TRABAJO DÍAS LIBRES',          'monto' => $montoLT],
                ['concepto' => 'TRABAJO MEDIO DÍA',            'monto' => $montoMedioDia],
                ['concepto' => 'HORAS EXTRAS',                 'monto' => $detalle->monto_horas_extra],
                ['concepto' => 'BONO REGULAR',                 'monto' => $detalle->bono_regular ?? 0],
                ['concepto' => 'BONO POR PRODUCTIVIDAD',       'monto' => $detalle->bonos ?? 0],
                ['concepto' => 'ALIMENTACION',                 'monto' => $detalle->alimentacion ?? 0],
                ['concepto' => 'MOVILIDAD',                    'monto' => $detalle->viaticos ?? 0],
            ],
            'descuentos' => (function () use ($detalle, $empleado, $descDiasNoTrab, $descFaltas, $descSuspensiones) {
                $esSistemaONP = ($detalle->sistema_pensiones === 'ONP');
                $seguroVida   = ($empleado->essalud_vida ?? false)
                    ? round((float) ($empleado->val_essalud_vida ?? 0), 2)
                    : 0;

                return [
                    ['concepto' => 'RENTA QUINTA CATEGORÍA RETENCIONES', 'monto' => $detalle->quinta_categoria],
                    ['concepto' => 'SISTEMA NAC. DE PENSIONES DL 19990',  'monto' => $esSistemaONP ? $detalle->descuento_onp : 0],
                    ['concepto' => 'COMISIÓN AFP PORCENTUAL',             'monto' => !$esSistemaONP ? $detalle->descuento_afp_comision : 0],
                    ['concepto' => 'SPP - APORTACIÓN OBLIGATORIA',        'monto' => !$esSistemaONP ? $detalle->descuento_afp_aporte : 0],
                    ['concepto' => 'SEGURO',                              'monto' => !$esSistemaONP ? $detalle->descuento_afp_seguro : 0],
                    ['concepto' => 'DÍAS NO TRABAJADOS',                  'monto' => $descDiasNoTrab],
                    ['concepto' => 'FALTAS',                              'monto' => $descFaltas],
                    ['concepto' => 'SUSPENSIONES',                        'monto' => $descSuspensiones],
                    ['concepto' => 'OTROS DESCUENTOS',                    'monto' => round(($detalle->adelantos ?? 0) + $seguroVida, 2)],
                ];
            })(),
            'aportes_empleador' => [
                ['concepto' => 'PÓLIZA DE SEGURO - D. LEG. 688', 'monto' => 0],
                ['concepto' => 'ESSALUD (REGULAR) TRAB',         'monto' => $detalle->essalud],
                ['concepto' => 'SCTR SALUD',    'monto' => round($sueldoDelPeriodo * 0.006  * 1.18,   2)],
                ['concepto' => 'SCTR PENSIÓN',  'monto' => round($sueldoDelPeriodo * 0.009  * 1.2154, 2)],
                ['concepto' => 'VIDA LEY',      'monto' => round($sueldoDelPeriodo * 0.0057 * 1.18,   2)],
            ],
            'resumen' => (function () use ($detalle, $sueldoDelPeriodo, $descDiasNoTrab) {
                return [
                    'total_ingresos'   => round((float) ($detalle->total_ingresos ?? 0) + $descDiasNoTrab, 2),
                    'total_descuentos' => round((float) ($detalle->total_descuentos ?? 0) + $descDiasNoTrab, 2),
                    'neto_pagar'       => (float) ($detalle->neto_pagar ?? 0),
                    'total_aportes'    => round(
                        ($detalle->essalud ?? 0)
                        + ($sueldoDelPeriodo * 0.006  * 1.18)
                        + ($sueldoDelPeriodo * 0.009  * 1.2154)
                        + ($sueldoDelPeriodo * 0.0057 * 1.18),
                        2
                    ),
                ];
            })(),
            'asistencia' => [
                'dias_trabajados' => $detalle->dias_trabajados,
                'dias_no_laborados' => $empleadoExtra->dias_no_trab ?? (($detalle->faltas ?? 0) + ($detalle->permisos ?? 0) + ($detalle->suspensiones ?? 0)),
                'dias_libres' => $detalle->dias_libres,
                'libres_trabajados' => $detalle->libres_trabajados,
                'faltas' => $detalle->faltas,
                'permisos' => $detalle->permisos,
                'vacaciones' => $detalle->vacaciones,
                'descansos_medicos' => $detalle->descansos_medicos,
                'total_horas' => $detalle->total_horas,
            ],
        ];
    }
}
