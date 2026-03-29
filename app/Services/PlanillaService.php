<?php

namespace App\Services;

use App\Models\AdelantoDetalle;
use App\Models\Adelanto;
use App\Models\AdelantoPago;
use App\Models\Asistencia;
use App\Models\Configuracion;
use App\Models\ContratoHistorial;
use App\Models\DescuentoJudicial;
use App\Models\Empleado;
use App\Models\EmpleadoExtra;
use App\Models\HoraExtraDetalle;
use App\Models\Periodo;
use App\Models\Planilla;
use App\Models\PlanillaDetalle;
use App\Models\VacacionesCobro;
use App\Services\QuintaCategoriaService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PlanillaService
{
    protected TareoService $tareoService;
    protected QuintaCategoriaService $quintaCategoriaService;

    public function __construct(TareoService $tareoService, QuintaCategoriaService $quintaCategoriaService)
    {
        $this->tareoService = $tareoService;
        $this->quintaCategoriaService = $quintaCategoriaService;
    }

    /**
     * Calcular planilla mensual completa
     */
    public function calcularPlanilla(int $mes, int $anio): Planilla
    {
        $periodo = Periodo::obtenerOCrear($mes, $anio);

        // Pre-cargar TODAS las configuraciones en 1 sola query
        Configuracion::precargar();

        return DB::transaction(function () use ($periodo, $mes, $anio) {
            // Crear o actualizar planilla
            $planilla = Planilla::updateOrCreate(
                ['mes' => $mes, 'anio' => $anio],
                [
                    'periodo_id' => $periodo->id,
                    'estado' => 'CALCULADO',
                    'calculado_por' => auth()->id(),
                    'fecha_calculo' => now(),
                ]
            );

            // Eliminar detalles anteriores
            $planilla->detalles()->delete();

            // Obtener todos los empleados activos del mes (VIGENTE, NUEVO, SUSPENDIDO) + CESADOS del mes
            $empleados = Empleado::with(['cargo', 'area', 'turno', 'sistemaPension'])
                ->where(function ($q) use ($mes, $anio) {
                    $q->whereIn('situacion_contractual', ['VIGENTE', 'NUEVO', 'SUSPENDIDO'])
                      ->orWhere(function ($q2) use ($mes, $anio) {
                          $q2->where('situacion_contractual', 'CESADO')
                             ->whereMonth('fecha_cese', $mes)
                             ->whereYear('fecha_cese', $anio);
                      });
                })
                ->get();

            // Pre-cargar TODAS las asistencias del periodo en una sola query (evita N+1)
            $empleadoIds = $empleados->pluck('id')->toArray();
            $todasAsistencias = Asistencia::where('periodo_id', $periodo->id)
                ->whereIn('empleado_id', $empleadoIds)
                ->get()
                ->groupBy('empleado_id');

            // Pre-cargar empleado_extras (solo para bono, viáticos, alimentación)
            $todosExtras = EmpleadoExtra::where('periodo_id', $periodo->id)
                ->whereIn('empleado_id', $empleadoIds)
                ->get()
                ->keyBy('empleado_id');

            // Pre-cargar descuentos judiciales activos
            $todosDescuentosJudiciales = DescuentoJudicial::whereIn('empleado_id', $empleadoIds)
                ->where('activo', true)
                ->get()
                ->groupBy('empleado_id');

            // Pre-cargar sueldos históricos desde contratos_historial para el mes/año calculado
            // Igual que TareoService: usa el contrato vigente en ese período, no el sueldo actual del empleado
            $primerDia = Carbon::create($anio, $mes, 1)->format('Y-m-d');
            $ultimoDia  = Carbon::create($anio, $mes)->endOfMonth()->format('Y-m-d');
            $sueldosHistoricos = ContratoHistorial::whereIn('empleado_id', $empleadoIds)
                ->where('fecha_inicio', '<=', $ultimoDia)
                ->where(function ($q) use ($primerDia) {
                    $q->where('fecha_fin', '>=', $primerDia)
                      ->orWhereNull('fecha_fin');
                })
                ->orderBy('fecha_inicio', 'desc')
                ->get()
                ->groupBy('empleado_id')
                ->map(fn ($contratos) => (float) $contratos->first()->sueldo);

            $totalIngresos = 0;
            $totalDescuentos = 0;
            $totalAportes = 0;
            $totalNeto = 0;

            foreach ($empleados as $empleado) {
                $asistenciasEmpleado = $todasAsistencias->get($empleado->id, collect());
                $extraEmpleado = $todosExtras->get($empleado->id);
                $descJudicialesEmpleado = $todosDescuentosJudiciales->get($empleado->id, collect());
                $sueldoHistorico = $sueldosHistoricos->get($empleado->id) ?? (float) $empleado->sueldo_base;
                $detalle = $this->calcularEmpleado($planilla, $empleado, $mes, $anio, $asistenciasEmpleado, $extraEmpleado, $descJudicialesEmpleado, $sueldoHistorico);
                $totalIngresos += $detalle->total_ingresos;
                $totalDescuentos += $detalle->total_descuentos;
                $totalAportes += $detalle->total_aportes;
                $totalNeto += $detalle->neto_pagar;
            }

            // Actualizar totales de planilla
            $planilla->update([
                'total_ingresos' => $totalIngresos,
                'total_descuentos' => $totalDescuentos,
                'total_aportes' => $totalAportes,
                'total_neto' => $totalNeto,
                'total_trabajadores' => $empleados->count(),
            ]);

            return $planilla->load('detalles.empleado');
        });
    }

    /**
     * Calcular planilla individual de un empleado DIRECTO desde asistencias reales
     * @param $asistenciasPreCargadas - colección de asistencias pre-cargadas (evita N+1)
     * @param $empleadoExtraPrecargado - registro empleado_extras pre-cargado (solo para bono/viáticos/alimentación)
     */
    public function calcularEmpleado(Planilla $planilla, Empleado $empleado, int $mes, int $anio, $asistenciasPreCargadas = null, $empleadoExtraPrecargado = null, $descuentosJudicialesPreCargados = null, ?float $sueldoHistorico = null): PlanillaDetalle
    {
        // Sueldo base a usar: histórico del mes (contratos_historial) o el actual del empleado como fallback
        $sueldoBase = $sueldoHistorico ?? (float) $empleado->sueldo_base;

        // Obtener el periodo
        $periodo = Periodo::obtenerOCrear($mes, $anio);
        $diasMes = Carbon::create($anio, $mes)->daysInMonth;

        // Usar asistencias pre-cargadas o cargar desde BD
        $asistencias = $asistenciasPreCargadas ?? Asistencia::where('empleado_id', $empleado->id)
            ->where('periodo_id', $periodo->id)
            ->get();

        // ============ CONTEOS DIRECTOS DESDE ASISTENCIAS REALES ============
        $conteos = [
            'TD' => 0, 'TN' => 0, 'N' => 0, '0.5' => 0, 'DL' => 0, 'LS' => 0, 'LT' => 0, 'DM' => 0,
            'F'  => 0, 'P'  => 0, 'SU' => 0, 'V'   => 0, 'LFA' => 0, 'LP' => 0,
            'LM' => 0, 'R'  => 0, 'TF' => 0, 'TFD' => 0, 'LF'  => 0, 'LSG' => 0,
        ];
        foreach ($asistencias as $asistencia) {
            $tipo = strtoupper($asistencia->tipo_registro);
            if (isset($conteos[$tipo])) {
                $conteos[$tipo]++;
            }
        }

        // Fórmulas idénticas al TareoService (fuente de verdad)
        // DIAS = conteo bruto de registros (cada 0.5 cuenta como 1 entrada)
        // TOTAL = valor ponderado ('0.5' vale medio día real)
        $pCount      = $conteos['P'] ?? 0;
        $pEsExcluido = $pCount > 3;
        $diasTotal   = array_sum(array_values($conteos)) - $conteos['V'] - ($conteos['R'] ?? 0) - ($conteos['LSG'] ?? 0)
                       - ($pEsExcluido ? $pCount : 0);
        $dExtra      = $conteos['LT'] * 1.5 + $conteos['TF'] * 2;
        $diasNoTrab  = $pEsExcluido ? 0 : $pCount; // P≤3 → resta del TOTAL; P>3 → ya excluido de DIAS
        $dReducidos  = ($conteos['F'] + $conteos['SU']) * 1.5;
        // REDONDEO: R, LSG y P>3 se excluyen del check de completitud
        $totalRegistros = array_sum(array_values($conteos)) - ($conteos['R'] ?? 0) - ($conteos['LSG'] ?? 0)
                          - ($pEsExcluido ? $pCount : 0);
        $hayRedondeo = ($diasMes !== 30 && $totalRegistros >= $diasMes);
        $baseCalculo = $hayRedondeo ? 30 : $diasTotal;
        // Cuando hay redondeo (base=30), las vacaciones no están excluidas → restarlas.
        // Cuando no hay redondeo (base=diasTotal), V ya fue excluido al calcular diasTotal.
        $totalDias   = $baseCalculo - ($conteos['0.5'] ?? 0) * 0.5 + $dExtra - $dReducidos - $diasNoTrab
                       - ($hayRedondeo ? $conteos['V'] : 0);

        // ============ ADELANTOS — se calcula SIEMPRE, antes del early return ============
        // Así el descuento por adelanto aparece aunque el empleado no tenga asistencias ese mes
        $adelantosViejoSistemaEarly = round(
            (float) AdelantoDetalle::where('empleado_id', $empleado->id)
                ->where('periodo_id', $periodo->id)
                ->sum('monto'),
            2
        );
        $pagosDelPeriodo = AdelantoPago::where('periodo_id', $periodo->id)
            ->whereHas('adelanto', function ($q) use ($empleado) {
                $q->where('empleado_id', $empleado->id);
            })
            ->get();
        $adelantosNuevoSistemaEarly = round((float) $pagosDelPeriodo->sum('monto'), 2);
        // Marcar como PAGADO solo las PENDIENTES
        foreach ($pagosDelPeriodo->where('estado', 'PENDIENTE') as $pago) {
            $pago->update(['estado' => 'PAGADO', 'fecha_pago' => now()]);
            $pago->adelanto->recalcular();
        }
        $adelantosTotalEarly = $adelantosViejoSistemaEarly + $adelantosNuevoSistemaEarly;

        // Descuento judicial — se calcula SIEMPRE, antes del early return
        $montoJudicial = 0;
        if ($descuentosJudicialesPreCargados !== null) {
            $montoJudicial = round((float) $descuentosJudicialesPreCargados->sum('monto'), 2);
        } else {
            $montoJudicial = round(
                (float) DescuentoJudicial::where('empleado_id', $empleado->id)
                    ->where('activo', true)
                    ->sum('monto'),
                2
            );
        }

        // Si no tiene asistencias registradas Y tampoco vacaciones, devolver detalle con adelantos aplicados
        // Importante: si tiene días 'V' (vacaciones), dejar continuar para calcular monto_vacaciones
        if ($asistencias->isEmpty() || ($totalDias <= 0 && $conteos['V'] <= 0)) {
            return PlanillaDetalle::create([
                'planilla_id' => $planilla->id,
                'empleado_id' => $empleado->id,
                'cargo_nombre' => $empleado->cargo->nombre ?? '',
                'area_nombre' => $empleado->area->nombre ?? '',
                'sueldo_base' => $sueldoBase,
                'sistema_pensiones' => $empleado->sistema_pensiones ?? 'ONP',
                'dias_trabajados' => 0,
                'dias_libres' => 0,
                'libres_trabajados' => 0,
                'faltas' => 0,
                'permisos' => 0,
                'suspensiones' => 0,
                'descansos_medicos' => 0,
                'vacaciones' => 0,
                'accidentes' => 0,
                'parada_planta' => 0,
                'total_horas' => 0,
                'remuneracion_basica' => 0,
                'asignacion_familiar' => 0,
                'bonos' => 0,
                'monto_horas_extra' => 0,
                'monto_libres_trabajados' => 0,
                'monto_vacaciones' => 0,
                'total_ingresos' => 0,
                'remuneracion_computable' => 0,
                'descuento_onp' => 0,
                'descuento_afp_aporte' => 0,
                'descuento_afp_comision' => 0,
                'descuento_afp_seguro' => 0,
                'descuento_afp_total' => 0,
                'quinta_categoria' => 0,
                'descuento_faltas' => 0,
                'descuento_permisos' => 0,
                'descuento_suspensiones' => 0,
                'adelantos' => $adelantosTotalEarly,
                'judicial' => $montoJudicial,
                'otros_descuentos' => 0,
                'total_descuentos' => $adelantosTotalEarly + $montoJudicial,
                'neto_pagar' => 0,
                'monto_neto_depositar' => 0,
                'essalud' => 0,
                'total_aportes' => 0,
            ]);
        }

        // Valores calculados directo desde conteos de asistencias
        $diasRedondeados   = (float) $totalDias;
        $faltas            = $conteos['F'];
        $vacaciones        = $conteos['V'];
        $descansosMedicos  = $conteos['DM'];
        $permisos          = $conteos['P'];
        $suspensiones      = $conteos['SU'];

        // Valores manuales del usuario: bono, viáticos, alimentación (desde empleado_extras)
        $empleadoExtra = $empleadoExtraPrecargado ?? EmpleadoExtra::where('empleado_id', $empleado->id)
            ->where('periodo_id', $periodo->id)
            ->first();
        $bonos        = (float) ($empleadoExtra->bono        ?? 0);
        $viaticos     = (float) ($empleadoExtra->viaticos     ?? 0);
        $alimentacion = (float) ($empleadoExtra->alimentacion ?? 0);

        // Adelantos ya calculados antes del early return — reutilizar
        $adelantosTotal = $adelantosTotalEarly;
        // $montoJudicial ya calculado antes del early return

        // Parámetros del sistema (ya están en cache estático de Configuracion)
        $asignacionFamiliarMonto = (float) ($empleado->val_asig_familiar ?? 113);
        $tasaONP = (float) Configuracion::obtener('tasa_onp', 13) / 100;
        $tasaEssalud = (float) Configuracion::obtener('tasa_essalud', 9) / 100;

        // ============ CÁLCULO DE INGRESOS ============

        // Remuneración básica proporcional (S. Tareo)
        // Divisor siempre 30, independiente de los días reales del mes
        $diasDelPeriodo = 30;
        $remuneracionBasica = ($sueldoBase / 30) * $diasRedondeados;

        // Asignación familiar
        $asignacionFamiliar = $empleado->tiene_asignacion_familiar ? $asignacionFamiliarMonto : 0;

        // Bono regular del empleado
        $bonoRegular = (float) ($empleado->bono_regular ?? 0);

        // Bonos (ya viene desde empleado_extra)
        $montoBonos = $bonos;

        // ============ CÁLCULO DE HORAS EXTRA ============
        // Fórmula: Jornal = Sueldo / Días del mes
        //          Valor hora = Jornal / 8
        //          Primeras 2 horas extra del día: valor_hora × 1.25
        //          Horas extra excedentes (>2): valor_hora × 1.35
        $montoHorasExtra = 0;
        // Jornal diario — divisor siempre 30
        $jornalDiario = $sueldoBase / 30;
        $valorHoraNormal = $jornalDiario / 8;

        $horasExtraDetalles = HoraExtraDetalle::where('empleado_id', $empleado->id)
            ->where('periodo_id', $periodo->id)
            ->get();

        foreach ($horasExtraDetalles as $detalle) {
            $totalHorasDia = (float) $detalle->total_horas;
            if ($totalHorasDia <= 0) continue;

            // Tramo 25%: primeras 2 horas
            $horasTramo25 = min($totalHorasDia, 2);
            // Tramo 35%: horas que excedan las 2
            $horasTramo35 = max($totalHorasDia - 2, 0);

            $montoHorasExtra += ($horasTramo25 * $valorHoraNormal * 1.25)
                              + ($horasTramo35 * $valorHoraNormal * 1.35);
        }
        $montoHorasExtra = round($montoHorasExtra, 2);

        // ============ CÁLCULO DE VACACIONES ============
        // Vacaciones = Jornal × días de vacaciones (V del tareo)
        $montoVacaciones = round($jornalDiario * $vacaciones, 2);

        // ============ CÁLCULO DE VACACIONES COBRADAS ============
        $diasVacCobradas = (int) VacacionesCobro::where('empleado_id', $empleado->id)
            ->where('periodo_id', $periodo->id)
            ->max('dias') ?? 0;
        $montoVacCobradas = round($jornalDiario * $diasVacCobradas, 2);

        // ============ REGLA: 0 DÍAS TRABAJADOS → devolver con adelantos aplicados ============
        // Solo se aplica si además no hay vacaciones — un empleado en vacaciones todo el mes
        // tiene $diasRedondeados = 0 pero sí debe cobrar su remuneración vacacional.
        if ($diasRedondeados <= 0 && $vacaciones <= 0) {
            return PlanillaDetalle::create([
                'planilla_id' => $planilla->id,
                'empleado_id' => $empleado->id,
                'cargo_nombre' => $empleado->cargo->nombre ?? '',
                'area_nombre' => $empleado->area->nombre ?? '',
                'sueldo_base' => $sueldoBase,
                'sistema_pensiones' => $empleado->sistema_pensiones ?? 'ONP',
                'dias_trabajados' => 0,
                'dias_libres' => 0,
                'libres_trabajados' => 0,
                'faltas' => $faltas,
                'permisos' => $permisos,
                'suspensiones' => $suspensiones,
                'descansos_medicos' => $descansosMedicos,
                'vacaciones' => $vacaciones,
                'accidentes' => 0,
                'parada_planta' => 0,
                'total_horas' => 0,
                'remuneracion_basica' => 0,
                'asignacion_familiar' => 0,
                'bonos' => 0,
                'monto_horas_extra' => 0,
                'monto_libres_trabajados' => 0,
                'monto_vacaciones' => 0,
                'total_ingresos' => 0,
                'remuneracion_computable' => 0,
                'descuento_onp' => 0,
                'descuento_afp_aporte' => 0,
                'descuento_afp_comision' => 0,
                'descuento_afp_seguro' => 0,
                'descuento_afp_total' => 0,
                'quinta_categoria' => 0,
                'descuento_faltas' => 0,
                'descuento_permisos' => 0,
                'descuento_suspensiones' => 0,
                'adelantos' => $adelantosTotal,
                'judicial' => $montoJudicial,
                'otros_descuentos' => 0,
                'total_descuentos' => $adelantosTotal + $montoJudicial,
                'neto_pagar' => 0,
                'monto_neto_depositar' => 0,
                'essalud' => 0,
                'total_aportes' => 0,
            ]);
        }

        // Total ingresos (incluye viáticos y alimentación como ingresos no computables)
        $totalIngresos = $remuneracionBasica + $asignacionFamiliar + $bonoRegular + $montoVacaciones + $montoVacCobradas + $montoBonos + $montoHorasExtra + $viaticos + $alimentacion;

        // Remuneración computable (Rem. Bruta = S.Tareo + Asig.Fam + Bono Regular + Vacaciones + Vac.Cobradas + Horas Extra)
        // Se usa como base para pensiones, EsSalud y 5ta categoría
        $remuneracionComputable = $remuneracionBasica + $asignacionFamiliar + $bonoRegular + $montoVacaciones + $montoVacCobradas + $montoHorasExtra;

        // Guardar rem_bruta en empleado_extras para histórico mensual
        if ($empleadoExtra) {
            $empleadoExtra->update(['rem_bruta' => round($remuneracionComputable, 2)]);
        }

        // ============ CÁLCULO DE DESCUENTOS ============

        // Descuento por faltas
        $valorDiario = $sueldoBase / 30;
        $descuentoFaltas = $faltas * $valorDiario;

        // Descuento por permisos: los días 'P' ya están excluidos de totalDias (diasNoTrab),
        // por lo que el salario proporcional ya los descuenta implícitamente. Cobrar adicional sería doble penalización.
        $descuentoPermisos = 0;

        // Descuento por suspensiones
        $descuentoSuspensiones = $suspensiones * $valorDiario;

        // Base para pensiones: Rem.Bruta sin bono regular (consistente con la vista de Planilla)
        $baseAfecta = $remuneracionComputable - $bonoRegular;
        if ($baseAfecta < 0) $baseAfecta = 0;

        // Descuento ONP o AFP
        $descuentoONP = 0;
        $descuentoAfpAporte = 0;
        $descuentoAfpComision = 0;
        $descuentoAfpSeguro = 0;
        $descuentoAfpTotal = 0;

        // Usar sistema_pension si existe, sino usar sistema_pensiones
        $sistemaPension = $empleado->sistemaPension ?? null;
        
        if ($sistemaPension) {
            // Nuevo sistema con sistema_pension_id
            if ($sistemaPension->tipo === 'ONP') {
                $descuentoONP = round($baseAfecta * ($sistemaPension->aporte / 100), 2);
            } else {
                // AFP
                $descuentoAfpAporte = round($baseAfecta * ($sistemaPension->aporte / 100), 2);
                $descuentoAfpComision = round($baseAfecta * ($sistemaPension->comision / 100), 2);
                $descuentoAfpSeguro = round($baseAfecta * ($sistemaPension->seguro / 100), 2);
                $descuentoAfpTotal = $descuentoAfpAporte + $descuentoAfpComision + $descuentoAfpSeguro;
            }
        } else {
            // Fallback al sistema antiguo
            if ($empleado->sistema_pensiones === 'ONP') {
                $descuentoONP = round($baseAfecta * $tasaONP, 2);
            } else {
                // AFP - usando el modelo AFP antiguo
                $afp = $empleado->afp;
                if ($afp) {
                    $descuentoAfpAporte = round($baseAfecta * ($afp->aporte_obligatorio / 100), 2);
                    $descuentoAfpComision = round($baseAfecta * ($afp->comision_flujo / 100), 2);
                    $descuentoAfpSeguro = round($baseAfecta * ($afp->prima_seguro / 100), 2);
                    $descuentoAfpTotal = $descuentoAfpAporte + $descuentoAfpComision + $descuentoAfpSeguro;
                }
            }
        }

        $totalDescuentos = $descuentoONP + $descuentoAfpTotal +
                          $descuentoFaltas + $descuentoPermisos + $descuentoSuspensiones;

        // ============ CÁLCULO DE 5TA CATEGORÍA ============
        $quintaCategoria = $this->quintaCategoriaService->calcularRetencionMensual(
            $empleado, $mes, $anio, $remuneracionComputable
        );

        $totalDescuentos += $quintaCategoria;
        $totalDescuentos += $adelantosTotal;
        $totalDescuentos += $montoJudicial;

        // Adelanto recibido este periodo (se guarda en BD pero no altera el neto)
        $adelantoRecibido = round(
            (float) Adelanto::where('empleado_id', $empleado->id)
                ->where('periodo_id', $periodo->id)
                ->sum('monto_total'),
            2
        );

        // Neto a pagar = ingresos - descuentos (judicial ya incluido)
        $netoPagar = $totalIngresos - $totalDescuentos;
        if ($netoPagar < 0) $netoPagar = 0;

        // Otros descuentos = bono + viaticos + alimentacion
        $otrosDescuentos = round($montoBonos + $viaticos + $alimentacion, 2);

        // Monto neto a depositar = neto_pagar - otros_descuentos
        $montoNetoDepositar = max(0, round($netoPagar - $otrosDescuentos, 2));

        // ============ APORTES DEL EMPLEADOR ============
        $essalud = round($remuneracionComputable * $tasaEssalud, 2);
        $totalAportes = $essalud;

        // Crear detalle
        return PlanillaDetalle::create([
            'planilla_id' => $planilla->id,
            'empleado_id' => $empleado->id,
            'cargo_nombre' => $empleado->cargo->nombre ?? '',
            'area_nombre' => $empleado->area->nombre ?? '',
            'sueldo_base' => $sueldoBase,
            'sistema_pensiones' => $empleado->sistema_pensiones ?? ($sistemaPension->tipo ?? 'ONP'),

            'dias_trabajados' => $diasRedondeados,
            'd_extra'         => $dExtra,
            'dias_no_trab'    => $diasNoTrab,
            'd_reducidos'     => $dReducidos,
            'dias_libres' => 0,
            'libres_trabajados' => 0,
            'faltas' => $faltas,
            'permisos' => $permisos,
            'suspensiones' => $suspensiones,
            'descansos_medicos' => $descansosMedicos,
            'vacaciones' => $vacaciones,
            'accidentes' => 0,
            'parada_planta' => 0,
            'total_horas' => 0,

            'remuneracion_basica' => $remuneracionBasica,
            'asignacion_familiar' => $asignacionFamiliar,
            'bonos'       => $montoBonos,
            'bono_regular' => $bonoRegular,
            'viaticos'     => $viaticos,
            'alimentacion' => $alimentacion,
            'adelanto_recibido' => $adelantoRecibido,
            'monto_horas_extra' => $montoHorasExtra,
            'monto_libres_trabajados' => 0,
            'monto_vacaciones' => $montoVacaciones,
            'dias_vac_cobradas' => $diasVacCobradas,
            'monto_vac_cobradas' => $montoVacCobradas,
            'total_ingresos' => $totalIngresos,
            'remuneracion_computable' => $remuneracionComputable,

            'descuento_onp' => $descuentoONP,
            'descuento_afp_aporte' => $descuentoAfpAporte,
            'descuento_afp_comision' => $descuentoAfpComision,
            'descuento_afp_seguro' => $descuentoAfpSeguro,
            'descuento_afp_total' => $descuentoAfpTotal,
            'quinta_categoria' => $quintaCategoria,
            'descuento_faltas' => $descuentoFaltas,
            'descuento_permisos' => $descuentoPermisos,
            'descuento_suspensiones' => $descuentoSuspensiones,
            'adelantos' => $adelantosTotal,
            'judicial' => $montoJudicial,
            'otros_descuentos' => $otrosDescuentos,
            'total_descuentos' => $totalDescuentos,

            'neto_pagar' => $netoPagar,
            'monto_neto_depositar' => $montoNetoDepositar,

            'essalud' => $essalud,
            'total_aportes' => $totalAportes,
        ]);
    }

    /**
     * Calcular resumen de asistencias desde colección pre-cargada (evita queries adicionales)
     */
    private function resumenDesdeAsistencias($asistencias): array
    {
        $totales = [
            'dias_trabajados' => 0,
            'horas_totales' => 0,
            'dias_libres' => 0,
            'libres_trabajados' => 0,
            'descansos_medicos' => 0,
            'faltas' => 0,
            'permisos' => 0,
            'suspensiones' => 0,
            'accidentes' => 0,
            'vacaciones' => 0,
            'licencia_paternidad' => 0,
            'parada_planta' => 0,
        ];

        foreach ($asistencias as $asistencia) {
            $tipo = $asistencia->tipo_registro;
            $horas = $asistencia->horas_trabajadas;

            if (in_array($tipo, Asistencia::JORNADAS)) {
                $totales['dias_trabajados']++;
                $totales['horas_totales'] += $horas;
            }

            match ($tipo) {
                'DL' => $totales['dias_libres']++,
                'LT' => (function() use (&$totales, $horas) {
                    $totales['libres_trabajados']++;
                    $totales['horas_totales'] += $horas;
                })(),
                'DM' => $totales['descansos_medicos']++,
                'F' => $totales['faltas']++,
                'P' => $totales['permisos']++,
                'SU' => $totales['suspensiones']++,
                'AC' => $totales['accidentes']++,
                'V' => $totales['vacaciones']++,
                'LP' => $totales['licencia_paternidad']++,
                'PP' => $totales['parada_planta']++,
                default => null,
            };
        }

        return $totales;
    }
}
