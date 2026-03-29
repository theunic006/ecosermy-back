<?php

namespace App\Services;

use App\Models\Asistencia;
use App\Models\ContratoHistorial;
use App\Models\Empleado;
use App\Models\Periodo;
use App\Models\EmpleadoExtra;
use App\Models\HoraExtraDetalle;
use App\Models\Adelanto;
use App\Models\AdelantoDetalle;
use App\Models\AdelantoPago;
use App\Models\VacacionesCobro;
use Carbon\Carbon;

class TareoService
{
    /**
     * Obtener tareo completo del mes con paginación
     */
    public function obtenerTareoMes(int $mes, int $anio, ?int $area_id = null, int $page = 1, int $perPage = 15, ?string $unidad = null, ?string $situacion = null, ?string $apellido = null): array
    {
        $periodo = Periodo::obtenerOCrear($mes, $anio);
        $diasEnMes = Carbon::create($anio, $mes)->daysInMonth;

        $query = Empleado::with(['cargo', 'area', 'turno'])
            ->orderBy('apellidos');

        // Filtrar por situación contractual
        if ($situacion) {
            $query->where('situacion_contractual', $situacion);
        }
        // Si $situacion es null = "Todas las situaciones" → sin filtro

        if ($area_id) {
            $query->porArea($area_id);
        }

        // Filtrar por unidad si se proporciona
        if ($unidad) {
            $query->where('unidad', $unidad);
        }

        // Filtrar por apellido si se proporciona
        if ($apellido) {
            $query->where('apellidos', 'like', '%' . $apellido . '%');
        }

        // Obtener total antes de paginar
        $total = $query->count();
        
        // Aplicar paginación
        $empleados = $query->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get();
        
        $empleadoIds = $empleados->pluck('id')->toArray();

        // Solo cargar asistencias de los empleados paginados
        $asistencias = Asistencia::where('periodo_id', $periodo->id)
            ->whereIn('empleado_id', $empleadoIds)
            ->get()
            ->groupBy('empleado_id');

        // Obtener extras mensuales solo de empleados paginados
        $extras = EmpleadoExtra::where('periodo_id', $periodo->id)
            ->whereIn('empleado_id', $empleadoIds)
            ->get()
            ->keyBy('empleado_id');

        // Obtener detalles de horas extra
        $horasExtraDetalles = HoraExtraDetalle::where('periodo_id', $periodo->id)
            ->whereIn('empleado_id', $empleadoIds)
            ->orderBy('fecha')
            ->get()
            ->groupBy('empleado_id');

        // Obtener detalles de adelantos
        $adelantoDetalles = AdelantoDetalle::where('periodo_id', $periodo->id)
            ->whereIn('empleado_id', $empleadoIds)
            ->orderBy('fecha')
            ->get()
            ->groupBy('empleado_id');

        // Obtener cobros de vacaciones
        $vacacionesCobro = VacacionesCobro::where('periodo_id', $periodo->id)
            ->whereIn('empleado_id', $empleadoIds)
            ->orderBy('anio_periodo')
            ->get()
            ->groupBy('empleado_id');

        // Sueldo histórico: buscar en contratos_historial el contrato activo en este mes/año.
        // Ej: empleado con sueldo 1600 en marzo y contrato nuevo en abril (2600)
        //     → tareo de marzo muestra 1600, tareo de abril muestra 2600.
        $primerDia = Carbon::create($anio, $mes, 1)->format('Y-m-d');
        $ultimoDia  = Carbon::create($anio, $mes)->endOfMonth()->format('Y-m-d');
        $sueldosHistoricos = ContratoHistorial::whereIn('empleado_id', $empleadoIds)
            ->where('fecha_inicio', '<=', $ultimoDia)
            ->where(function ($q) use ($primerDia) {
                $q->where('fecha_fin', '>=', $primerDia)
                  ->orWhereNull('fecha_fin');
            })
            ->orderBy('fecha_inicio', 'desc')   // contrato más reciente que cubre el mes
            ->get()
            ->groupBy('empleado_id')
            ->map(fn ($contratos) => $contratos->first()->sueldo);   // sueldo del contrato activo

        // Obtener cuotas de adelantos asignadas a este periodo (columna "Adelanto" en tareo)
        // Solo muestra lo asignado al mes exacto — refleja el mismo valor que "Desc por Adelanto" en planilla
        $adelantoPagos = AdelantoPago::with(['adelanto' => function ($q) {
                $q->select('id', 'empleado_id', 'monto_total', 'tasa', 'monto_con_interes', 'num_cuotas', 'fecha_adelanto', 'descripcion', 'estado');
            }])
            ->where('periodo_id', $periodo->id)
            ->whereHas('adelanto', function ($q) use ($empleadoIds) {
                $q->whereIn('empleado_id', $empleadoIds);
            })
            ->orderBy('num_cuota')
            ->get()
            ->groupBy(function ($pago) {
                return $pago->adelanto->empleado_id;
            });

        // Adelantos TOMADOS este periodo (nuevo sistema — para mostrar en columna "Adelantos")
        $adelantosTomados = Adelanto::where('periodo_id', $periodo->id)
            ->whereIn('empleado_id', $empleadoIds)
            ->get()
            ->groupBy('empleado_id');

        $resultado = [];

        foreach ($empleados as $empleado) {
            $diasEmpleado = [];
            $totales = $this->inicializarTotales();

            $asistenciasEmpleado = $asistencias->get($empleado->id, collect());
            
            // keyBy('dia') para O(1) lookups en vez de firstWhere en loop 31×N
            $asistenciasPorDia = $asistenciasEmpleado->keyBy('dia');

            // Inicializar conteos para calcular totales
            $conteos = [
                'TD' => 0, 'TN' => 0, 'N' => 0, '0.5' => 0, 'DL' => 0, 'LS' => 0, 'LT' => 0, 'DM' => 0,
                'F' => 0, 'P' => 0, 'SU' => 0, 'V' => 0, 'LFA' => 0, 'LP' => 0,
                'LM' => 0, 'R' => 0, 'TF' => 0, 'TFD' => 0, 'LF' => 0, 'LSG' => 0,
            ];

            for ($dia = 1; $dia <= 31; $dia++) {
                if ($dia <= $diasEnMes) {
                    $asistencia = $asistenciasPorDia->get($dia);
                    $diasEmpleado[$dia] = $asistencia ? [
                        'id' => $asistencia->id,
                        'tipo' => $asistencia->tipo_registro,
                        'horas' => $asistencia->horas_trabajadas,
                        'observacion' => $asistencia->observacion,
                        'lt_acumulado' => $asistencia->lt_acumulado ?? false,
                    ] : null;

                    if ($asistencia) {
                        $this->acumularTotal($totales, $asistencia->tipo_registro, $asistencia->horas_trabajadas);
                        // Contar cada tipo de registro
                        $tipo = strtoupper($asistencia->tipo_registro);
                        if (isset($conteos[$tipo])) {
                            $conteos[$tipo]++;
                        }
                    }
                } else {
                    $diasEmpleado[$dia] = ['tipo' => '-', 'disabled' => true];
                }
            }

            // Obtener extras del empleado
            $empleadoExtra = $extras->get($empleado->id);

            // Calcular días acumulados desde las asistencias LT
            $diasAcumulados = $asistenciasEmpleado->where('tipo_registro', 'LT')
                ->where('lt_acumulado', true)
                ->count() * 0.5;

            // Calcular nuevos totales (V excluido del conteo, se paga como ingreso en planilla)
            // DIAS = conteo bruto de registros (V, R y LSG excluidos, se tratan como celdas vacías)
            // TOTAL = valor ponderado ('0.5' vale medio día real)
            $pCount = $conteos['P'] ?? 0;
            $pEsExcluido = $pCount > 3;
            $diasTotal = array_sum(array_values($conteos)) - ($conteos['V'] ?? 0) - ($conteos['R'] ?? 0) - ($conteos['LSG'] ?? 0)
                         - ($pEsExcluido ? $pCount : 0);
            $dExtra = ($conteos['LT'] ?? 0) * 1.5 + ($conteos['TF'] ?? 0) * 2;
            $diasNoTrab = $pEsExcluido ? 0 : $pCount; // P≤3 → resta del TOTAL; P>3 → ya excluido de DIAS
            $dReducidos = ($conteos['F'] ?? 0) * 1.5 + ($conteos['SU'] ?? 0) * 1.5;
            // REDONDEO: R, LSG y P>3 se excluyen del check de completitud
            $totalRegistros = array_sum(array_values($conteos)) - ($conteos['R'] ?? 0) - ($conteos['LSG'] ?? 0)
                              - ($pEsExcluido ? $pCount : 0);
            $hayRedondeo = ($diasEnMes !== 30 && $totalRegistros >= $diasEnMes);
            $baseCalculo = $hayRedondeo ? 30 : $diasTotal;
            // Cuando hay redondeo (base=30), las vacaciones no están excluidas → restarlas.
            // Cuando no hay redondeo (base=diasTotal), V ya fue excluido al calcular diasTotal.
            $totalDias = $baseCalculo - ($conteos['0.5'] ?? 0) * 0.5 + $dExtra - $dReducidos - $diasNoTrab
                         - ($hayRedondeo ? ($conteos['V'] ?? 0) : 0);

            // Construir array de totales con valores guardados o calculados
            $totalesResumen = [
                'TD' => $empleadoExtra->td ?? 0,
                'TN' => $empleadoExtra->tn ?? 0,
                'DL' => $empleadoExtra->dl ?? 0,
                'LT' => $empleadoExtra->lt ?? 0,
                'DM' => $empleadoExtra->dm ?? 0,
                'F' => $empleadoExtra->f ?? 0,
                'P' => $empleadoExtra->p ?? 0,
                'SU' => $empleadoExtra->su ?? 0,
                'V' => $empleadoExtra->v ?? 0,
                'LP' => $empleadoExtra->lp ?? 0,
                'LM' => $empleadoExtra->lm ?? 0,
                'R' => $empleadoExtra->r ?? 0,
                'LSG' => $empleadoExtra->lsg ?? 0,
                'TF' => $empleadoExtra->tf ?? 0,
                'TFD' => $empleadoExtra->tfd ?? 0,
                'LF' => $empleadoExtra->lf ?? 0,
            ];

            $resultado[] = [
                'id' => $empleado->id,
                'codigo' => $empleado->codigo_trabajador,
                'nombre_completo' => $empleado->nombre_completo,
                'situacion_contractual' => $empleado->situacion_contractual ?? 'VIGENTE',
                'bono_regular' => $empleado->bono_regular ?? 0,
                'contrato_inicio' => $empleado->contrato_inicio ? $empleado->contrato_inicio->format('Y-m-d') : null,
                'contrato_fin' => $empleado->contrato_fin ? $empleado->contrato_fin->format('Y-m-d') : null,
                'fecha_cese' => $empleado->fecha_cese ? $empleado->fecha_cese->format('Y-m-d') : null,
                'motivo_cese' => $empleado->motivo_cese ?? null,
                'cargo' => $empleado->cargo->nombre ?? '',
                'area' => $empleado->area->nombre ?? '',
                'unidad' => $empleado->unidad ?? '',
                'turno' => $empleado->turno ? $empleado->turno->nombre_formato : 'N/A',
                'sueldo_base' => $sueldosHistoricos->get($empleado->id) ?? $empleado->sueldo_base,
                'dias' => $diasEmpleado,
                'totales' => $totales,
                'totales_resumen' => $totalesResumen,
                'totales_calculados' => [
                    'dias' => $empleadoExtra->dias ?? $diasTotal,
                    'redondeo' => $empleadoExtra->redondeo ?? null,
                    'd_extra' => $empleadoExtra->d_extra ?? $dExtra,
                    'dias_no_trab' => $empleadoExtra->dias_no_trab ?? $diasNoTrab,
                    'd_reducidos' => $empleadoExtra->d_reducidos ?? $dReducidos,
                    'total' => $empleadoExtra->total_dias ?? $totalDias,
                ],
                'extras' => [
                    'bono' => $empleadoExtra->bono ?? 0,
                    'detalle_bono' => $empleadoExtra->detalle_bono ?? null,
                    'viaticos' => $empleadoExtra->viaticos ?? 0,
                    'detalle_movilidad' => $empleadoExtra->detalle_movilidad ?? null,
                    'alimentacion' => $empleadoExtra->alimentacion ?? 0,
                    'detalle_alimentacion' => $empleadoExtra->detalle_alimentacion ?? null,
                    'hora_extra_inicio' => $empleadoExtra->hora_extra_inicio ?? null,
                    'hora_extra_fin' => $empleadoExtra->hora_extra_fin ?? null,
                    'hora_extra_total' => ($horasExtraDetalles->get($empleado->id) ?? collect())->sum('total_horas'),
                    'otros_descuentos' => $empleadoExtra->otros_descuentos ?? 0,
                    'descripcion_otros_descuentos' => $empleadoExtra->descripcion_otros_descuentos ?? null,
                    'dias_acumulados' => $diasAcumulados,
                    'horas_extra_detalles' => ($horasExtraDetalles->get($empleado->id) ?? collect())->map(function ($d) {
                        return [
                            'id' => $d->id,
                            'fecha' => $d->fecha->format('Y-m-d'),
                            'hora_inicio' => $d->hora_inicio,
                            'hora_fin' => $d->hora_fin,
                            'total_horas' => $d->total_horas,
                        ];
                    })->values()->toArray(),
                    'adelanto_detalles' => ($adelantoDetalles->get($empleado->id) ?? collect())->map(function ($d) {
                        return [
                            'id' => $d->id,
                            'fecha' => $d->fecha->format('Y-m-d'),
                            'monto' => $d->monto,
                            'descripcion' => $d->descripcion,
                        ];
                    })->values()->toArray(),
                    'adelanto_total' => ($adelantoDetalles->get($empleado->id) ?? collect())->sum('monto'),
                    // Nuevo sistema: adelantos TOMADOS este periodo (préstamos registrados)
                    'adelantos_tomados_total' => (float) ($adelantosTomados->get($empleado->id) ?? collect())->sum('monto_total'),
                    'adelantos_tomados' => ($adelantosTomados->get($empleado->id) ?? collect())->map(function ($a) {
                        return [
                            'id' => $a->id,
                            'monto_total' => $a->monto_total,
                            'num_cuotas' => $a->num_cuotas,
                            'monto_cuota' => $a->monto_cuota,
                            'tasa' => $a->tasa,
                            'estado' => $a->estado,
                            'fecha_adelanto' => $a->fecha_adelanto,
                            'descripcion' => $a->descripcion,
                        ];
                    })->values()->toArray(),
                    // Pagos de adelantos programados para este periodo (nuevo sistema cuotas)
                    'pago_adelanto_detalles' => ($adelantoPagos->get($empleado->id) ?? collect())->map(function ($p) {
                        return [
                            'id' => $p->id,
                            'adelanto_id' => $p->adelanto_id,
                            'num_cuota' => $p->num_cuota,
                            'monto' => $p->monto,
                            'estado' => $p->estado,
                            'adelanto' => $p->adelanto ? [
                                'monto_total' => $p->adelanto->monto_total,
                                'tasa' => $p->adelanto->tasa,
                                'monto_con_interes' => $p->adelanto->monto_con_interes,
                                'num_cuotas' => $p->adelanto->num_cuotas,
                                'fecha_adelanto' => $p->adelanto->fecha_adelanto,
                                'descripcion' => $p->adelanto->descripcion,
                            ] : null,
                        ];
                    })->values()->toArray(),
                    'pago_adelanto_total' => ($adelantoPagos->get($empleado->id) ?? collect())->sum('monto'),
                    'vacaciones_cobro' => ($vacacionesCobro->get($empleado->id) ?? collect())->map(function ($c) {
                        return [
                            'id' => $c->id,
                            'anio_periodo' => $c->anio_periodo,
                            'fecha_inicio' => $c->fecha_inicio?->format('Y-m-d'),
                            'fecha_fin' => $c->fecha_fin?->format('Y-m-d'),
                            'fecha_cobro' => $c->fecha_cobro?->format('Y-m-d'),
                            'detalle' => $c->detalle,
                            'dias' => $c->dias,
                        ];
                    })->values()->toArray(),
                ],
            ];
        }

        return [
            'periodo' => [
                'id' => $periodo->id,
                'mes' => $mes,
                'anio' => $anio,
                'estado' => $periodo->estado,
                'nombre' => $periodo->nombre,
                'dias_en_mes' => $diasEnMes,
            ],
            'empleados' => $resultado,
            'pagination' => [
                'total' => $total,
                'per_page' => $perPage,
                'current_page' => $page,
                'last_page' => ceil($total / $perPage),
                'from' => (($page - 1) * $perPage) + 1,
                'to' => min($page * $perPage, $total),
            ],
        ];
    }

    /**
     * Registrar asistencia individual
     */
    public function registrarAsistencia(array $data): Asistencia
    {
        $periodo = Periodo::obtenerOCrear($data['mes'], $data['anio']);

        if (!$periodo->estaAbierto()) {
            throw new \Exception('El período está cerrado. No se pueden registrar asistencias.');
        }

        $fecha = Carbon::create($data['anio'], $data['mes'], $data['dia']);
        $empleado = Empleado::with('turno')->find($data['empleado_id']);
        $horas = Asistencia::horasSegunTipo($data['tipo_registro'], $empleado);

        return Asistencia::updateOrCreate(
            [
                'empleado_id' => $data['empleado_id'],
                'fecha' => $fecha->toDateString(),
            ],
            [
                'periodo_id' => $periodo->id,
                'dia' => $data['dia'],
                'tipo_registro' => $data['tipo_registro'],
                'horas_trabajadas' => $horas,
                'observacion' => $data['observacion'] ?? null,
                'registrado_por' => auth()->id(),
            ]
        );
    }

    /**
     * Registrar asistencia masiva
     */
    public function registrarMasivo(array $data): int
    {
        $periodo = Periodo::obtenerOCrear($data['mes'], $data['anio']);

        if (!$periodo->estaAbierto()) {
            throw new \Exception('El período está cerrado. No se pueden registrar asistencias.');
        }

        // Obtener IDs únicos de empleados
        $empleadoIds = array_unique(array_column($data['registros'], 'empleado_id'));
        
        // Pre-cargar todos los empleados con turnos en una sola query
        $empleados = Empleado::with('turno')
            ->whereIn('id', $empleadoIds)
            ->get()
            ->keyBy('id');

        // Agrupar registros para hacer bulk upsert
        $asistencias = [];
        $empleadosAfectados = [];

        foreach ($data['registros'] as $registro) {
            $empleado = $empleados->get($registro['empleado_id']);
            
            if (!$empleado) {
                continue;
            }

            $fecha = Carbon::create($data['anio'], $data['mes'], $registro['dia']);
            $empleadosAfectados[] = $registro['empleado_id'];
            $horas = Asistencia::horasSegunTipo($registro['tipo_registro'], $empleado);

            $asistencias[] = [
                'empleado_id' => $registro['empleado_id'],
                'periodo_id' => $periodo->id,
                'fecha' => $fecha->toDateString(),
                'dia' => $registro['dia'],
                'tipo_registro' => $registro['tipo_registro'],
                'horas_trabajadas' => $horas,
                'observacion' => $registro['observacion'] ?? null,
                'registrado_por' => auth()->id(),
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        // Hacer upsert masivo (insertar o actualizar)
        if (!empty($asistencias)) {
            Asistencia::upsert(
                $asistencias,
                ['empleado_id', 'fecha'], // Campos únicos
                ['tipo_registro', 'horas_trabajadas', 'observacion', 'updated_at'] // Campos a actualizar
            );
        }

        // Actualizar días redondeados de los empleados afectados
        $empleadosAfectados = array_unique($empleadosAfectados);
        if (!empty($empleadosAfectados)) {
            $this->actualizarDiasRedondeadosEmpleados($empleadosAfectados, $data['mes'], $data['anio'], $periodo->id);
        }
        
        return count($asistencias);
    }

    /**
     * Eliminar asistencias en lote (limpiar celdas del tareo)
     */
    public function eliminarMasivo(array $data): int
    {
        $periodo = Periodo::obtenerOCrear($data['mes'], $data['anio']);

        if (!$periodo->estaAbierto()) {
            throw new \Exception('El período está cerrado. No se pueden eliminar asistencias.');
        }

        $count = 0;
        $empleadosAfectados = [];

        foreach ($data['registros'] as $registro) {
            $deleted = Asistencia::where('empleado_id', $registro['empleado_id'])
                ->where('periodo_id', $periodo->id)
                ->where('dia', $registro['dia'])
                ->delete();
            if ($deleted) {
                $count += $deleted;
                $empleadosAfectados[] = $registro['empleado_id'];
            }
        }

        // Recalcular totales de los empleados afectados
        $empleadosAfectados = array_unique($empleadosAfectados);
        if (!empty($empleadosAfectados)) {
            $this->actualizarDiasRedondeadosEmpleados($empleadosAfectados, $data['mes'], $data['anio'], $periodo->id);
        }

        return $count;
    }

    /**
     * Actualizar días redondeados y totales para todos los empleados de un mes
     */
    public function actualizarDiasRedondeadosPorMes(int $mes, int $anio): void
    {
        $periodo = Periodo::where('mes', $mes)->where('anio', $anio)->first();
        if (!$periodo) {
            return;
        }

        // Obtener TODOS los empleados vigentes, no solo los que tienen asistencias
        $empleadoIds = Empleado::vigentes()->pluck('id')->toArray();

        $this->actualizarDiasRedondeadosEmpleados($empleadoIds, $mes, $anio, $periodo->id);
    }

    /**
     * Actualizar días redondeados solo para empleados específicos
     */
    private function actualizarDiasRedondeadosEmpleados(array $empleadoIds, int $mes, int $anio, int $periodoId): void
    {
        $diasEnMes = Carbon::create($anio, $mes)->daysInMonth;

        // Obtener todas las asistencias de estos empleados en una sola query
        $asistencias = Asistencia::whereIn('empleado_id', $empleadoIds)
            ->where('periodo_id', $periodoId)
            ->get()
            ->groupBy('empleado_id');

        foreach ($empleadoIds as $empleadoId) {
            $asistenciasEmpleado = $asistencias->get($empleadoId, collect());
            $this->actualizarTotalesMensualesOptimizado($empleadoId, $asistenciasEmpleado, $periodoId, $diasEnMes);
        }
    }

    /**
     * Actualizar totales mensuales de un empleado (versión optimizada)
     */
    private function actualizarTotalesMensualesOptimizado(int $empleadoId, $asistencias, int $periodoId, int $diasEnMes): void
    {
        // Contar cada tipo de registro
        $conteos = [
            'TD' => 0, 'TN' => 0, 'N' => 0, '0.5' => 0, 'DL' => 0, 'LS' => 0, 'LT' => 0, 'DM' => 0,
            'F' => 0, 'P' => 0, 'SU' => 0, 'V' => 0, 'LFA' => 0, 'LP' => 0,
            'LM' => 0, 'R' => 0, 'TF' => 0, 'TFD' => 0, 'LF' => 0, 'LSG' => 0,
        ];

        $totales = $this->inicializarTotales();

        foreach ($asistencias as $asistencia) {
            $tipo = strtoupper($asistencia->tipo_registro);
            if (isset($conteos[$tipo])) {
                $conteos[$tipo]++;
            }
            $this->acumularTotal($totales, $asistencia->tipo_registro, $asistencia->horas_trabajadas);
        }
        
        // Calcular nuevos totales simplificados (V, R y LSG excluidos del conteo, tratados como celdas vacías)
        // DIAS = conteo bruto de registros (V, R y LSG no cuentan)
        // TOTAL = valor ponderado ('0.5' vale medio día real)
        $pCount = $conteos['P'] ?? 0;
        $pEsExcluido = $pCount > 3;
        $diasTotal = array_sum(array_values($conteos)) - ($conteos['V'] ?? 0) - ($conteos['R'] ?? 0) - ($conteos['LSG'] ?? 0)
                     - ($pEsExcluido ? $pCount : 0);
        $dExtra = ($conteos['LT'] ?? 0) * 1.5 + ($conteos['TF'] ?? 0) * 2;
        $diasNoTrab = $pEsExcluido ? 0 : $pCount; // P≤3 → resta del TOTAL; P>3 → ya excluido de DIAS
        $dReducidos = ($conteos['F'] ?? 0) * 1.5 + ($conteos['SU'] ?? 0) * 1.5;
        // REDONDEO: R, LSG y P>3 se excluyen del check de completitud
        $totalRegistros = array_sum(array_values($conteos)) - ($conteos['R'] ?? 0) - ($conteos['LSG'] ?? 0)
                          - ($pEsExcluido ? $pCount : 0);
        if ($diasEnMes !== 30) {
            $redondeo = ($totalRegistros >= $diasEnMes) ? 30 : $diasTotal;
        } else {
            $redondeo = null;
        }
        $hayRedondeo = ($diasEnMes !== 30 && $totalRegistros >= $diasEnMes);
        $baseCalculo = $hayRedondeo ? 30 : $diasTotal;
        // Cuando hay redondeo (base=30), las vacaciones no están excluidas → restarlas.
        // Cuando no hay redondeo (base=diasTotal), V ya fue excluido al calcular diasTotal.
        $totalDias = $baseCalculo - ($conteos['0.5'] ?? 0) * 0.5 + $dExtra - $dReducidos - $diasNoTrab
                     - ($hayRedondeo ? ($conteos['V'] ?? 0) : 0);

        // Actualizar o crear el registro de extras con todos los totales
        EmpleadoExtra::updateOrCreate(
            [
                'empleado_id' => $empleadoId,
                'periodo_id' => $periodoId,
            ],
            [
                'td' => $conteos['TD'],
                'tn' => $conteos['TN'],
                'n' => $conteos['N'],
                'medio_dia' => $conteos['0.5'],
                'dl' => $conteos['DL'],
                'ls' => $conteos['LS'],
                'lt' => $conteos['LT'],
                'dm' => $conteos['DM'],
                'f' => $conteos['F'],
                'p' => $conteos['P'],
                'su' => $conteos['SU'],
                'v' => $conteos['V'],
                'lfa' => $conteos['LFA'],
                'lp' => $conteos['LP'],
                'lm' => $conteos['LM'],
                'r' => $conteos['R'],
                'lsg' => $conteos['LSG'],
                'tf' => $conteos['TF'],
                'tfd' => $conteos['TFD'],
                'lf' => $conteos['LF'],
                'dias' => $diasEnMes,
                'redondeo' => $redondeo,
                'd_extra' => $dExtra,
                'dias_no_trab' => $diasNoTrab,
                'd_reducidos' => $dReducidos,
                'total_dias' => $totalDias,
            ]
        );
    }



    /**
     * Obtener resumen mensual de un empleado
     */
    public function resumenEmpleado(int $empleado_id, int $mes, int $anio): array
    {
        $periodo = Periodo::where('mes', $mes)->where('anio', $anio)->first();
        if (!$periodo) {
            return $this->inicializarTotales();
        }

        $asistencias = Asistencia::where('empleado_id', $empleado_id)
            ->where('periodo_id', $periodo->id)
            ->get();

        $totales = $this->inicializarTotales();
        foreach ($asistencias as $asistencia) {
            $this->acumularTotal($totales, $asistencia->tipo_registro, $asistencia->horas_trabajadas);
        }

        return $totales;
    }

    /**
     * Inicializar array de totales
     */
    private function inicializarTotales(): array
    {
        return [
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
    }

    /**
     * Acumular totales según tipo de registro
     */
    private function acumularTotal(array &$totales, string $tipo, float $horas): void
    {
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
}
