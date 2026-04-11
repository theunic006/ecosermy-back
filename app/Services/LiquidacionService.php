<?php

namespace App\Services;

use App\Models\Empleado;
use App\Models\Liquidacion;
use App\Models\LiquidacionDetalle;
use App\Models\Adelanto;
use Carbon\Carbon;

class LiquidacionService
{
    /**
     * Calcula una liquidación completa para un empleado
     */
    /**
     * @param float $promGratificacion  Promedio de gratificación percibida (1/6) — único campo manual
     * @param bool $incluirVacacionesPendientes  Si incluye vacaciones de periodos anteriores
     * @param int $vacacionesDiasEditable  Días de vacaciones pendientes (editable por usuario)
     */
    public function calcular(Empleado $empleado, string $motivoCese, ?string $fechaCeseStr = null, float $otrosDescuentos = 0, float $promGratificacion = 0, float $otrosIngresos = 0, string $otrosIngresosDesc = '', bool $incluirVacacionesPendientes = true, int $vacacionesDiasEditable = null): Liquidacion
    {
        $fechaCese    = $fechaCeseStr ? Carbon::parse($fechaCeseStr) : ($empleado->fecha_cese ?? now());
        $fechaIngreso = $empleado->fecha_ingreso;

        // ===== REMUNERACIÓN COMPUTABLE =====
        // Según Excel: Sueldo Básico + Asig. Familiar + Prom. Gratificación (1/6)
        $sueldoBase   = (float) ($empleado->sueldo_base ?? 0);
        $asigFamiliar = $empleado->tiene_asignacion_familiar ? (float) ($empleado->val_asig_familiar ?? 0) : 0;
        $remComputable = $sueldoBase + $asigFamiliar + $promGratificacion;

        // Base vacacional = solo Sueldo Básico + Asig. Familiar (sin Prom. Grat.)
        $baseVacaciones = $sueldoBase + $asigFamiliar;

        // ===== TIEMPO DE SERVICIO TOTAL =====
        [$tsAnos, $tsMeses, $tsDias] = $this->calcularTiempoServicio($fechaIngreso, $fechaCese);

        // ===== CTS TRUNCA (usa remComputable completo) =====
        [$ctsMeses, $ctsDias, $ctsTrunca] = $this->calcularCTS($fechaIngreso, $fechaCese, $remComputable);

        // ===== VACACIONES (usa baseVacaciones + aplica descuento AFP/ONP) =====
        $sistemaPension = $empleado->sistemaPension; // requiere eager load
        [$vacDiasPendientes, $vacNoGozadas, $vacTruncasMeses, $vacTruncasDias, $vacTruncas, $vacDescPension, $vacNeto, $vacDiasDisponibles, $vacPeriodos] =
            $this->calcularVacaciones($fechaIngreso, $fechaCese, $baseVacaciones, $sistemaPension, $empleado->id, $incluirVacacionesPendientes, $vacacionesDiasEditable);

        // ===== GRATIFICACIÓN TRUNCA (usa solo Sueldo + AF, sin Prom. Grat.) =====
        [$gratSemestre, $gratMeses, $gratDias, $gratTrunca, $bonifExtra] =
            $this->calcularGratificacionTrunca($fechaIngreso, $fechaCese, $baseVacaciones);

        // ===== INDEMNIZACIÓN =====
        $aplicaIndem  = in_array($motivoCese, ['DESPIDO']);
        $indemnizacion = $aplicaIndem
            ? $this->calcularIndemnizacion($empleado, $fechaIngreso, $fechaCese, $remComputable)
            : 0;

        // ===== ADELANTOS PENDIENTES =====
        $adelantosPendientes = Adelanto::where('empleado_id', $empleado->id)
            ->whereIn('estado', ['PENDIENTE', 'EN_PAGO'])
            ->sum('saldo_pendiente');

        // ===== AFP/ONP SOBRE OTROS INGRESOS =====
        $otrosIngresosDescPension = 0.0;
        if ($otrosIngresos > 0 && $sistemaPension) {
            if ($sistemaPension->tipo === 'ONP') {
                $tasaOtros = (float)($sistemaPension->aporte ?? 13) / 100;
            } else {
                $tasaOtros = (
                    (float)($sistemaPension->aporte   ?? 10) +
                    (float)($sistemaPension->comision ?? 0) +
                    (float)($sistemaPension->seguro   ?? 0)
                ) / 100;
            }
            $otrosIngresosDescPension = round($otrosIngresos * $tasaOtros, 2);
        }

        // ===== TOTALES =====
        // Vacaciones bruto como ingreso; descuentos pensión sobre vac + otros como descuentos
        $totalIngresos  = $ctsTrunca + $vacNoGozadas + $vacTruncas + $gratTrunca + $bonifExtra + $indemnizacion + $otrosIngresos;
        $totalDescuentos = (float) $adelantosPendientes + $otrosDescuentos + $vacDescPension + $otrosIngresosDescPension;
        $totalNeto = $totalIngresos - $totalDescuentos;

        // Etiqueta del sistema de pensión para los detalles
        $pensionNombre = $sistemaPension ? "({$sistemaPension->tipo}) {$sistemaPension->nombre}" : '';

        // Crear o actualizar liquidación
        $liquidacion = Liquidacion::updateOrCreate(
            ['empleado_id' => $empleado->id, 'estado' => 'BORRADOR'],
            [
                'fecha_cese'                   => $fechaCese,
                'fecha_ingreso'                => $fechaIngreso,
                'motivo_cese'                  => $motivoCese,
                'tipo_contrato'                => $empleado->tipo_contrato,
                'remuneracion_basica'          => $sueldoBase,
                'asignacion_familiar'          => $asigFamiliar,
                'prom_gratificacion'           => $promGratificacion,
                'bono_regular'                 => 0,
                'remuneracion_computable'      => $remComputable,
                // Tiempo total de servicios
                'tiempo_servicio_anos'         => $tsAnos,
                'tiempo_servicio_meses'        => $tsMeses,
                'tiempo_servicio_dias'         => $tsDias,
                // CTS
                'cts_meses'                    => $ctsMeses,
                'cts_dias'                     => $ctsDias,
                'cts_trunca'                   => $ctsTrunca,
                // Vacaciones
                'vacaciones_dias_pendientes'   => $vacDiasPendientes,
                'vacaciones_no_gozadas'        => $vacNoGozadas,
                'vacaciones_truncas_meses'     => $vacTruncasMeses,
                'vacaciones_truncas_dias'      => $vacTruncasDias,
                'vacaciones_truncas'           => $vacTruncas,
                'vacaciones_base'              => $baseVacaciones,
                'vacaciones_descuento_pension' => $vacDescPension,
                'vacaciones_neto'              => $vacNeto,
                'incluir_vacaciones_pendientes' => $incluirVacacionesPendientes,
                'vacaciones_dias_disponibles'  => $vacDiasDisponibles,
                'vacaciones_periodos_pendientes' => $vacPeriodos,
                // Gratificación
                'gratificacion_semestre'       => $gratSemestre,
                'gratificacion_meses'          => $gratMeses,
                'gratificacion_dias'           => $gratDias,
                'gratificacion_trunca'         => $gratTrunca,
                'bonif_extraordinaria'         => $bonifExtra,
                // Indemnización
                'aplica_indemnizacion'         => $aplicaIndem,
                'indemnizacion'                => $indemnizacion,
                // Totales
                'total_ingresos'               => round($totalIngresos, 2),
                'adelantos_pendientes'         => round($adelantosPendientes, 2),
                'otros_descuentos'                  => $otrosDescuentos,
                'otros_ingresos'                    => $otrosIngresos,
                'otros_ingresos_descripcion'        => $otrosIngresosDesc ?: null,
                'otros_ingresos_descuento_pension'  => $otrosIngresosDescPension,
                'total_descuentos'                  => round($totalDescuentos, 2),
                'total_neto'                   => round($totalNeto, 2),
                'creado_por'                   => auth()->id(),
            ]
        );

        // Regenerar detalles con nombre del sistema de pensión
        $this->generarDetalles($liquidacion, $fechaIngreso, $fechaCese, $pensionNombre);

        return $liquidacion->load(['empleado', 'detalles']);
    }

    /**
     * Tiempo exacto de servicios: años, meses y días entre fechaIngreso y fechaCese
     */
    private function calcularTiempoServicio(Carbon $fechaIngreso, Carbon $fechaCese): array
    {
        // Se cuenta el día de cese como día trabajado (+1 día inclusivo)
        $ceseInclusive = $fechaCese->copy()->addDay();

        $anos  = (int) $fechaIngreso->diffInYears($ceseInclusive);
        $temp  = $fechaIngreso->copy()->addYears($anos);
        $meses = (int) $temp->diffInMonths($ceseInclusive);
        $temp->addMonths($meses);
        $dias  = (int) $temp->diffInDays($ceseInclusive);

        return [$anos, $meses, $dias];
    }

    /**
     * CTS Trunca: proporcional desde inicio del semestre actual hasta fecha de cese
     * CTS = (RemComp / 12) × meses + (RemComp / 360) × días
     */
    private function calcularCTS(Carbon $fechaIngreso, Carbon $fechaCese, float $remComputable): array
    {
        // Determinar inicio del semestre actual de CTS
        $mesCese = $fechaCese->month;
        if ($mesCese >= 5 && $mesCese <= 10) {
            // Semestre may-oct → depósito noviembre
            $inicioSemestre = Carbon::create($fechaCese->year, 5, 1);
        } else {
            // Semestre nov-abr → depósito mayo
            $inicioSemestre = $mesCese >= 11
                ? Carbon::create($fechaCese->year, 11, 1)
                : Carbon::create($fechaCese->year - 1, 11, 1);
        }

        // Si entró después del inicio del semestre, usar fecha de ingreso
        $desde = $fechaIngreso->gt($inicioSemestre) ? $fechaIngreso->copy() : $inicioSemestre->copy();
        // El día de cese se cuenta como día trabajado (inclusivo)
        $hasta = $fechaCese->copy()->addDay();

        if ($hasta->lt($desde)) {
            return [0, 0, 0];
        }

        // Calcular meses COMPLETOS (enteros) y días sueltos
        $meses       = (int) $desde->diffInMonths($hasta);  // IMPORTANTE: int para evitar fracciones
        $diasSueltos = (int) $desde->copy()->addMonths($meses)->diffInDays($hasta);

        $cts = ($remComputable / 12) * $meses + ($remComputable / 360) * $diasSueltos;

        return [$meses, $diasSueltos, round($cts, 2)];
    }

    /**
     * Vacaciones truncas: proporcional del año incompleto desde último aniversario hasta cese.
     * Base = solo Sueldo Básico + Asig. Familiar (sin Prom. Gratificación, según Excel).
     * Fórmula: (Base/12)×meses + (Base/360)×días
     * Aplica descuento AFP/ONP sobre el bruto.
     * NUEVO: Incluye vacaciones pendientes de periodos anteriores desde vacaciones_control
     */
    private function calcularVacaciones(Carbon $fechaIngreso, Carbon $fechaCese, float $baseVacaciones, ?object $sistemaPension, int $empleadoId, bool $incluirPendientes = true, ?int $diasEditables = null): array
    {
        // === 1. VACACIONES NO GOZADAS (periodos anteriores desde vacaciones_control) ===
        $vacacionesPendientes = \App\Models\VacacionesControl::where('empleado_id', $empleadoId)
            ->whereIn('estado', ['PENDIENTE', 'PARCIAL'])
            ->get();

        $diasDisponibles = 0;
        $diasNoGozados = 0;
        $montoNoGozadas = 0;
        $periodosPendientes = [];
        
        foreach ($vacacionesPendientes as $periodo) {
            $diasPendientes = $periodo->dias_pendientes;
            $diasDisponibles += $diasPendientes;
            $periodosPendientes[] = [
                'anio_laboral' => $periodo->anio_laboral,
                'periodo_inicio' => $periodo->periodo_inicio,
                'periodo_fin' => $periodo->periodo_fin,
                'dias_pendientes' => $diasPendientes,
                'doble_pago' => $periodo->doble_pago,
            ];
        }
        
        // Si el usuario quiere incluir vacaciones pendientes
        if ($incluirPendientes && $diasEditables > 0) {
            // Usar los días editables directamente (ya vienen calculados desde el frontend)
            // Frontend calcula: dias_acumulados (antigüedad × 30) - total_gozados
            $diasNoGozados = $diasEditables;
            
            // Calcular monto simple: (Base/30) × días por cobrar
            // El frontend ya restó los gozados, así que estos son los días reales por pagar
            $montoNoGozadas = ($baseVacaciones / 30) * $diasNoGozados;
            
            // Si hay periodos vencidos con doble pago, aplicarlo proporcionalmente
            $hayDoblePago = $vacacionesPendientes->contains('doble_pago', true);
            if ($hayDoblePago) {
                // Calcular cuántos días corresponden a periodos vencidos
                $diasVencidos = 0;
                $diasNormales = 0;
                
                foreach ($vacacionesPendientes as $periodo) {
                    if ($diasNoGozados <= 0) break;
                    
                    $diasDelPeriodo = min($diasNoGozados, $periodo->dias_pendientes);
                    
                    if ($periodo->doble_pago) {
                        $diasVencidos += $diasDelPeriodo;
                    } else {
                        $diasNormales += $diasDelPeriodo;
                    }
                    
                    $diasNoGozados -= $diasDelPeriodo;
                }
                
                // Recalcular monto con doble pago
                $montoNoGozadas = (($baseVacaciones / 30) * $diasNormales) + 
                                  (($baseVacaciones / 30) * $diasVencidos * 2);
                
                // Restaurar contador
                $diasNoGozados = $diasEditables;
            }
        }
        
        // === 2. VACACIONES TRUNCAS (periodo actual incompleto) ===
        $ceseInclusive = $fechaCese->copy()->addDay();
        $anosCompletos = (int) $fechaIngreso->diffInYears($ceseInclusive);
        $fechaCorte = $fechaIngreso->copy()->addYears($anosCompletos);
        $mesesTruncos = (int) $fechaCorte->diffInMonths($ceseInclusive);
        $diasSueltos = (int) $fechaCorte->copy()->addMonths($mesesTruncos)->diffInDays($ceseInclusive);

        $vacTruncas = 0;
        if ($mesesTruncos >= 1) {
            $vacTruncas = ($baseVacaciones / 12) * $mesesTruncos
                        + ($baseVacaciones / 360) * $diasSueltos;
        }
        $vacTruncas = round($vacTruncas, 2);
        
        // === 3. TOTALES Y DESCUENTOS ===
        $totalVacaciones = $montoNoGozadas + $vacTruncas;
        
        $tasaPension = 0.0;
        if ($sistemaPension && $totalVacaciones > 0) {
            if ($sistemaPension->tipo === 'ONP') {
                $tasaPension = (float)($sistemaPension->aporte ?? 13) / 100;
            } else {
                $tasaPension = (
                    (float)($sistemaPension->aporte ?? 10) +
                    (float)($sistemaPension->comision ?? 0) +
                    (float)($sistemaPension->seguro ?? 0)
                ) / 100;
            }
        }

        $vacDescPension = round($totalVacaciones * $tasaPension, 2);
        $vacNeto = round($totalVacaciones - $vacDescPension, 2);

        return [
            (int) $diasNoGozados,          // días pendientes usados
            round($montoNoGozadas, 2),     // monto vacaciones no gozadas
            (int) $mesesTruncos,           // meses truncos
            (int) $diasSueltos,            // días sueltos
            $vacTruncas,                   // monto vacaciones truncas
            $vacDescPension,               // descuento pensión sobre total
            $vacNeto,                      // neto a pagar
            (int) $diasDisponibles,        // días totales disponibles
            $periodosPendientes,           // array de periodos pendientes
        ];
    }

    /**
     * Gratificación trunca = (RemComp / 6) × meses COMPLETOS en el semestre.
     * REGLA CLAVE: un mes solo se cuenta si el trabajador estuvo empleado
     * HASTA EL ÚLTIMO DÍA de ese mes. Si el cese cae antes del último día,
     * ese mes es parcial (informativo en $gratDias, no suma al cómputo).
     * Inafecta AFP/ONP (Ley 30334) + Bonificación extraordinaria 9% (Ley 29351).
     */
    private function calcularGratificacionTrunca(Carbon $fechaIngreso, Carbon $fechaCese, float $remComputable): array
    {
        $mesCese  = $fechaCese->month;
        $anioCese = $fechaCese->year;

        // Determinar semestre
        if ($mesCese >= 1 && $mesCese <= 6) {
            $semestre  = 'ENE-JUN';
            $mesInicio = 1;
            $mesFin    = 6;
        } else {
            $semestre  = 'JUL-DIC';
            $mesInicio = 7;
            $mesFin    = 12;
        }

        $meses    = 0;
        $gratDias = 0;

        for ($m = $mesInicio; $m <= $mesFin; $m++) {
            $inicioMes = Carbon::create($anioCese, $m, 1)->startOfDay();
            $finMes    = $inicioMes->copy()->endOfMonth()->startOfDay(); // último día 00:00

            // El trabajador aún no había ingresado → saltar este mes
            if ($fechaIngreso->copy()->startOfDay()->gt($finMes)) continue;

            // El cese ocurrió antes de que comenzara este mes → detener
            if ($fechaCese->copy()->startOfDay()->lt($inicioMes)) break;

            // El cese ocurre ANTES del último día del mes → mes incompleto
            if ($fechaCese->copy()->startOfDay()->lt($finMes)) {
                // Registrar días del mes parcial (informativo)
                $inicioEfectivo = $fechaIngreso->copy()->startOfDay()->gt($inicioMes)
                    ? $fechaIngreso->copy()->startOfDay()
                    : $inicioMes->copy();
                $gratDias = (int) $inicioEfectivo->diffInDays($fechaCese->copy()->startOfDay()) + 1;
                break; // No seguir contando meses
            }

            // El ingreso ocurrió DESPUÉS del primer día del mes → mes incompleto al inicio
            // (ej: ingresó el 9 de enero → enero no es mes completo)
            if ($fechaIngreso->copy()->startOfDay()->gt($inicioMes)) {
                continue; // No contar como mes completo
            }

            // Mes completo ✓
            $meses++;
        }

        $meses = min($meses, 6);

        if ($meses < 1) {
            return [$semestre, 0, $gratDias, 0, 0];
        }

        $gratTrunca = ($remComputable / 6) * $meses;
        $bonifExtra = $gratTrunca * 0.09; // 9% bonificación extraordinaria (Ley 29351)

        return [
            $semestre,
            $meses,
            $gratDias,
            round($gratTrunca, 2),
            round($bonifExtra, 2),
        ];
    }

    /**
     * Indemnización por despido arbitrario:
     * - Indefinido: 1.5 remuneraciones × años (máx 12 remuneraciones)
     * - Plazo fijo: 1.5 remuneraciones × meses restantes del contrato
     */
    private function calcularIndemnizacion(Empleado $empleado, Carbon $fechaIngreso, Carbon $fechaCese, float $remComputable): float
    {
        $tipoContrato = strtoupper($empleado->tipo_contrato ?? '');

        if (str_contains($tipoContrato, 'INDEFINIDO') || str_contains($tipoContrato, 'INDETERMINADO')) {
            $anos = $fechaIngreso->diffInYears($fechaCese);
            $mesesFraccion = $fechaIngreso->copy()->addYears($anos)->diffInMonths($fechaCese);
            $diasFraccion = $fechaIngreso->copy()->addYears($anos)->addMonths($mesesFraccion)->diffInDays($fechaCese);

            $indemnizacion = 1.5 * $remComputable * $anos
                           + (1.5 * $remComputable / 12) * $mesesFraccion
                           + (1.5 * $remComputable / 360) * $diasFraccion;

            // Tope: 12 remuneraciones
            $tope = 12 * $remComputable;
            return round(min($indemnizacion, $tope), 2);
        }

        // Plazo fijo: 1.5 × meses faltantes
        if ($empleado->contrato_fin && $fechaCese->lt($empleado->contrato_fin)) {
            $mesesRestantes = $fechaCese->diffInMonths($empleado->contrato_fin);
            $diasRestantes = $fechaCese->copy()->addMonths($mesesRestantes)->diffInDays($empleado->contrato_fin);

            $indemnizacion = (1.5 * $remComputable / 12) * $mesesRestantes
                           + (1.5 * $remComputable / 360) * $diasRestantes;

            // Tope: 12 remuneraciones
            $tope = 12 * $remComputable;
            return round(min($indemnizacion, $tope), 2);
        }

        return 0;
    }

    /**
     * Genera los detalles (conceptos línea por línea) de la liquidación.
     * @param string $pensionNombre  Label del sistema de pensión para mostrar en el descuento de vacaciones
     */
    private function generarDetalles(Liquidacion $liq, Carbon $fechaIngreso, Carbon $fechaCese, string $pensionNombre = ''): void
    {
        // Eliminar detalles previos
        $liq->detalles()->delete();

        $detalles = [];

        // CTS Trunca
        if ($liq->cts_trunca > 0) {
            $detalles[] = [
                'concepto'         => 'CTS Trunca',
                'tipo'             => 'INGRESO',
                'monto'            => $liq->cts_trunca,
                'periodo_desde'    => $fechaIngreso,
                'periodo_hasta'    => $fechaCese,
                'dias'             => $liq->cts_meses * 30 + $liq->cts_dias,
                'base_calculo'     => $liq->remuneracion_computable,
                'formula_aplicada' => "(RC/12)×{$liq->cts_meses}m + (RC/360)×{$liq->cts_dias}d = S/ {$liq->cts_trunca} | RC = S/ {$liq->remuneracion_computable}",
            ];
        }

        // Vacaciones no gozadas
        if ($liq->vacaciones_no_gozadas > 0) {
            $detalles[] = [
                'concepto'         => 'Vacaciones no gozadas',
                'tipo'             => 'INGRESO',
                'monto'            => $liq->vacaciones_no_gozadas,
                'dias'             => $liq->vacaciones_dias_pendientes,
                'base_calculo'     => $liq->remuneracion_computable,
                'formula_aplicada' => "(RC/30)×{$liq->vacaciones_dias_pendientes}d = S/ {$liq->vacaciones_no_gozadas}",
            ];
        }

        // Vacaciones truncas (bruto)
        if ($liq->vacaciones_truncas > 0) {
            $diasVac  = $liq->vacaciones_truncas_dias ?? 0;
            $baseVac  = $liq->vacaciones_base ?? $liq->remuneracion_computable;
            $detalles[] = [
                'concepto'         => 'Vacaciones truncas',
                'tipo'             => 'INGRESO',
                'monto'            => $liq->vacaciones_truncas,
                'dias'             => $liq->vacaciones_truncas_meses * 30 + $diasVac,
                'base_calculo'     => $baseVac,
                'formula_aplicada' => "(Base/12)×{$liq->vacaciones_truncas_meses}m + (Base/360)×{$diasVac}d = S/ {$liq->vacaciones_truncas} | Base Vac: S/ {$baseVac}",
            ];
        }

        // Descuento AFP/ONP sobre vacaciones truncas
        if (($liq->vacaciones_descuento_pension ?? 0) > 0) {
            $etiquetaPension = $pensionNombre ?: 'AFP/ONP';
            $tasa = ($liq->vacaciones_truncas > 0)
                ? round(($liq->vacaciones_descuento_pension / $liq->vacaciones_truncas) * 100, 2)
                : 0;
            $detalles[] = [
                'concepto'         => "Descuento {$etiquetaPension} — Vacaciones",
                'tipo'             => 'DESCUENTO',
                'monto'            => $liq->vacaciones_descuento_pension,
                'base_calculo'     => $liq->vacaciones_truncas,
                'formula_aplicada' => "Vacaciones bruto S/ {$liq->vacaciones_truncas} × {$tasa}% = S/ {$liq->vacaciones_descuento_pension}",
            ];
        }

        // Gratificación trunca
        if ($liq->gratificacion_trunca > 0) {
            $diasGrat = $liq->gratificacion_dias ?? 0;
            $notaDias = $diasGrat > 0 ? " (+{$diasGrat}d en mes parcial, no computable por ley)" : '';
            $detalles[] = [
                'concepto'         => "Gratificación trunca ({$liq->gratificacion_semestre})",
                'tipo'             => 'INGRESO',
                'monto'            => $liq->gratificacion_trunca,
                'base_calculo'     => $liq->remuneracion_computable,
                'formula_aplicada' => "(RC/6)×{$liq->gratificacion_meses}m = S/ {$liq->gratificacion_trunca}{$notaDias} | Inafecta Ley 30334",
            ];
        }

        // Bonificación extraordinaria (9%)
        if ($liq->bonif_extraordinaria > 0) {
            $detalles[] = [
                'concepto'         => 'Bonificación extraordinaria (9%)',
                'tipo'             => 'INGRESO',
                'monto'            => $liq->bonif_extraordinaria,
                'base_calculo'     => $liq->gratificacion_trunca,
                'formula_aplicada' => "Gratificación trunca × 9%",
            ];
        }

        // Indemnización
        if ($liq->indemnizacion > 0) {
            $detalles[] = [
                'concepto'         => 'Indemnización por despido arbitrario',
                'tipo'             => 'INGRESO',
                'monto'            => $liq->indemnizacion,
                'base_calculo'     => $liq->remuneracion_computable,
                'formula_aplicada' => "1.5 × RemComp × años servicio (tope 12 rem)",
            ];
        }

        // Adelantos pendientes
        if ($liq->adelantos_pendientes > 0) {
            $detalles[] = [
                'concepto'         => 'Adelantos/Préstamos pendientes',
                'tipo'             => 'DESCUENTO',
                'monto'            => $liq->adelantos_pendientes,
                'formula_aplicada' => 'Saldo pendiente de adelantos registrados',
            ];
        }

        // Otros descuentos
        if ($liq->otros_descuentos > 0) {
            $detalles[] = [
                'concepto'         => 'Otros descuentos',
                'tipo'             => 'DESCUENTO',
                'monto'            => $liq->otros_descuentos,
            ];
        }

        // Otros ingresos
        if (($liq->otros_ingresos ?? 0) > 0) {
            $desc = $liq->otros_ingresos_descripcion ?: 'Ingresos adicionales';
            $detalles[] = [
                'concepto'         => 'Otros ingresos',
                'tipo'             => 'INGRESO',
                'monto'            => $liq->otros_ingresos,
                'formula_aplicada' => $desc,
            ];
        }

        // Descuento AFP/ONP sobre otros ingresos
        if (($liq->otros_ingresos_descuento_pension ?? 0) > 0) {
            $etiquetaPension = $pensionNombre ?: 'AFP/ONP';
            $tasa = ($liq->otros_ingresos > 0)
                ? round(($liq->otros_ingresos_descuento_pension / $liq->otros_ingresos) * 100, 2)
                : 0;
            $detalles[] = [
                'concepto'         => "Descuento {$etiquetaPension} — Otros Ingresos",
                'tipo'             => 'DESCUENTO',
                'monto'            => $liq->otros_ingresos_descuento_pension,
                'base_calculo'     => $liq->otros_ingresos,
                'formula_aplicada' => "Otros ingresos S/ {$liq->otros_ingresos} × {$tasa}%",
            ];
        }

        foreach ($detalles as $detalle) {
            $liq->detalles()->create($detalle);
        }
    }

    /**
     * Aprobar una liquidación
     */
    public function aprobar(Liquidacion $liquidacion): Liquidacion
    {
        $liquidacion->update([
            'estado' => 'APROBADO',
            'aprobado_por' => auth()->id(),
            'fecha_aprobacion' => now(),
        ]);

        return $liquidacion->fresh(['empleado', 'detalles']);
    }

    /**
     * Marcar como pagada
     */
    public function marcarPagada(Liquidacion $liquidacion): Liquidacion
    {
        $liquidacion->update(['estado' => 'PAGADO']);
        return $liquidacion->fresh(['empleado', 'detalles']);
    }
}
