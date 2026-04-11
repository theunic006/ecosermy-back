<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Liquidación de Beneficios Sociales</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Helvetica', 'Arial', sans-serif; font-size: 8.5px; color: #1a1a1a; line-height: 1.2; }
        .page { padding: 15px 28px 10px 28px; }

        .titulo-principal {
            background-color: #0369a1;
            color: #fff; text-align: center; font-size: 12px; font-weight: 800;
            padding: 6px 0; letter-spacing: 2px; margin-bottom: 8px;
        }

        .datos-table { width: 100%; border-collapse: collapse; margin-bottom: 8px; border: 1.5px solid #0369a1; }
        .datos-table td { padding: 2px 8px; border: 1px solid #cbd5e1; font-size: 8px; }
        .datos-table .label { background-color: #f0f9ff; font-weight: 700; color: #0c4a6e; width: 28%; }

        .seccion {
            background-color: #0369a1;
            color: #fff; font-size: 8.5px; font-weight: 700; padding: 3px 10px;
            margin: 6px 0 3px 0; letter-spacing: 0.5px;
        }
        .seccion-info {
            background-color: #0284c7;
            color: #fff; font-size: 7.5px; font-weight: 600; padding: 2px 10px;
            margin-bottom: 2px; text-align: center;
        }

        .calc-table { width: 100%; border-collapse: collapse; margin-bottom: 3px; }
        .calc-table td { padding: 1.5px 6px; font-size: 8px; vertical-align: middle; }
        .calc-table .money { text-align: right; font-weight: 700; }
        .calc-table .total-row td { border-top: 1.5px solid #0369a1; font-weight: 700; font-size: 8.5px; }

        .formula-table { width: 100%; border-collapse: collapse; margin-bottom: 1px; }
        .formula-table td { padding: 1px 4px; font-size: 8px; vertical-align: middle; }
        .formula-table .num { text-align: right; font-weight: 600; }
        .formula-table .op { text-align: center; width: 20px; }
        .formula-table .periodo-box { background-color: #0284c7; color: #fff; text-align: center; padding: 1px 6px; font-weight: 600; font-size: 7.5px; }
        .formula-table .result { text-align: right; font-weight: 700; }
        .formula-table .gray-box { background-color: #d1d5db; text-align: center; padding: 1px 5px; font-weight: 600; }

        .total-seccion {
            background-color: #0284c7;
            color: #fff; font-weight: 700; padding: 3px 10px;
            font-size: 8.5px; margin: 2px 0 5px 0;
        }
        .total-seccion .tsl { float: left; text-transform: uppercase; }
        .total-seccion .tsr { float: right; }

        .pension-box { border: 1px solid #1a1a1a; border-collapse: collapse; font-size: 7px; }
        .pension-box td { padding: 1px 5px; border-bottom: 1px solid #e2e8f0; }
        .pension-box .header-row td { background-color: #f0f9ff; font-weight: 700; }
        .pension-box .total-afp td { border-top: 1px solid #1a1a1a; font-weight: 700; }
        .pension-box .total-onp td { font-weight: 700; font-size: 7.5px; }

        .total-final {
            background-color: #0369a1;
            color: #fff; font-weight: 800; padding: 5px 10px;
            font-size: 10px; margin: 8px 0 10px 0;
        }
        .total-final .tfl { float: left; }
        .total-final .tfr { float: right; }

        .total-bonif {
            background-color: #16a34a;
            color: #fff; font-weight: 700; padding: 3px 10px;
            font-size: 8.5px; margin: 2px 0 5px 0;
        }
        .total-bonif .tsl { float: left; }
        .total-bonif .tsr { float: right; }

        .total-desc {
            background-color: #dc2626;
            color: #fff; font-weight: 700; padding: 3px 10px;
            font-size: 8.5px; margin: 2px 0 5px 0;
        }

        .firma-section { margin-top: 12px; font-size: 8px; line-height: 1.3; }
        .firma-line { border-top: 1px solid #1a1a1a; width: 220px; margin-top: 25px; padding-top: 3px; text-align: center; margin-left: auto; }
        .firma-nombre { font-weight: 700; font-size: 8.5px; }
        .firma-dni { color: #dc2626; font-weight: 700; }

        .footer { text-align: center; margin-top: 8px; font-size: 6.5px; color: #94a3b8; border-top: 1px solid #e2e8f0; padding-top: 4px; }

        .clearfix::after { content: ""; display: table; clear: both; }
    </style>
</head>
<body>
<div class="page">

    {{-- ═══ TÍTULO ═══ --}}
    <div class="titulo-principal">LIQUIDACION DE BENEFICIOS SOCIALES</div>
    {{-- ═══ DATOS DEL TRABAJADOR ═══ --}}
    <table class="datos-table">
        <tr>
            <td class="label">NOMBRE DEL TRABAJADOR</td>
            <td>{{ strtoupper($empleado->apellidos) }}, {{ $empleado->nombres }}</td>
        </tr>
        <tr>
            <td class="label">CARGO</td>
            <td>{{ strtoupper($empleado->cargo->nombre ?? '—') }}</td>
        </tr>
        <tr>
            <td class="label">FECHA DE INGRESO</td>
            <td>{{ $liquidacion->fecha_ingreso ? $liquidacion->fecha_ingreso->format('d/m/Y') : '' }}</td>
        </tr>
        <tr>
            <td class="label">FECHA DE CESE</td>
            <td>{{ $liquidacion->fecha_cese ? $liquidacion->fecha_cese->format('d/m/Y') : '' }}</td>
        </tr>
        <tr>
            <td class="label">MOTIVO DE CESE</td>
            <td>{{ strtoupper($liquidacion->motivo_cese) }}</td>
        </tr>
        <tr>
            <td class="label">TIPO DE AFP/ONP</td>
            <td>{{ strtoupper($pensionInfo['nombre'] ?? 'AFP/ONP') }}</td>
        </tr>
        <tr>
            <td class="label">PERIODO DE TRABAJO</td>
            <td><strong>{{ $liquidacion->tiempo_servicio_anos }} AÑO{{ $liquidacion->tiempo_servicio_anos != 1 ? 'S' : '' }} {{ $liquidacion->tiempo_servicio_meses }} MES{{ $liquidacion->tiempo_servicio_meses != 1 ? 'ES' : '' }} {{ $liquidacion->tiempo_servicio_dias }} DIA{{ $liquidacion->tiempo_servicio_dias != 1 ? 'S' : '' }}</strong></td>
        </tr>
    </table>

    {{-- ═══ 1. REMUNERACIÓN COMPUTABLE ═══ --}}
    <div class="seccion">
        1.- REMUNERACION COMPUTABLE
        <span style="float:right;">MONTO</span>
    </div>

    <table class="calc-table">
        <tr>
            <td style="padding-left:40px;">SUELDO BASICO</td>
            <td class="money" style="width:120px;">{{ number_format($liquidacion->remuneracion_basica, 2) }}</td>
        </tr>
        <tr>
            <td style="padding-left:40px;">ASIGNACION FAMILIAR</td>
            <td class="money">{{ number_format($liquidacion->asignacion_familiar, 2) }}</td>
        </tr>
        @if($liquidacion->prom_gratificacion > 0)
        <tr>
            <td style="padding-left:40px;">PROMEDIO DE GRATIFICACION PERCIBIDA (1/6)</td>
            <td class="money">{{ number_format($liquidacion->prom_gratificacion, 2) }}</td>
        </tr>
        @endif
        @if($liquidacion->bono_regular > 0)
        <tr>
            <td style="padding-left:40px;">BONO REGULAR</td>
            <td class="money">{{ number_format($liquidacion->bono_regular, 2) }}</td>
        </tr>
        @endif
        <tr class="total-row">
            <td style="text-align:right;font-weight:700;">TOTAL REMUNERACION</td>
            <td class="money" style="font-size:10.5px;">{{ number_format($liquidacion->remuneracion_computable, 2) }}</td>
        </tr>
    </table>

    {{-- ═══ 2. CÁLCULO DE LA CTS ═══ --}}
    @if($liquidacion->cts_trunca > 0)
    <div class="seccion">2.- CALCULO DE LA CTS:</div>

    <table class="calc-table" style="margin-bottom:1px;">
        <tr>
            <td style="width:70px;"><strong>Periodo<br>de calculo</strong></td>
            <td colspan="3"><strong>{{ $ctsDeposito ?? 'CTS A DEPOSITAR' }}</strong><br>{{ $ctsDesde->format('d/m/Y') }} &nbsp;&nbsp;&nbsp; {{ $ctsHasta->format('d/m/Y') }}</td>
        </tr>
    </table>
    <div class="seccion-info">CTS calculada desde: {{ $ctsDesde->format('d/m/Y') }} hasta el {{ $liquidacion->fecha_cese->format('d/m/Y') }}</div>

    @php
        $ctsMesesMonto = round(($liquidacion->remuneracion_computable / 12) * $liquidacion->cts_meses, 2);
        $ctsDiasMonto  = round(($liquidacion->remuneracion_computable / 360) * $liquidacion->cts_dias, 2);
    @endphp

    <table class="formula-table">
        <tr>
            <td class="num" style="width:85px;">{{ number_format($liquidacion->remuneracion_computable, 2) }}</td>
            <td class="op">÷</td>
            <td style="width:30px;text-align:center;">12</td>
            <td class="op">X</td>
            <td class="periodo-box" style="width:50px;">{{ $liquidacion->cts_meses }}</td>
            <td>&nbsp;MESES</td>
            <td class="result" style="width:100px;">{{ number_format($ctsMesesMonto, 2) }}</td>
        </tr>
        <tr>
            <td class="num" style="width:85px;">{{ number_format($liquidacion->remuneracion_computable, 2) }}</td>
            <td class="op">÷</td>
            <td style="width:30px;text-align:center;">12</td>
            <td class="op">÷</td>
            <td style="text-align:center;">30</td>
            <td>
                <table style="border-collapse:collapse;display:inline-table;">
                    <tr>
                        <td style="padding:0;">X &nbsp;</td>
                        <td class="gray-box" style="padding:1px 6px;">{{ $liquidacion->cts_dias }}</td>
                        <td style="padding:0;">&nbsp;DIAS</td>
                    </tr>
                </table>
            </td>
            <td class="result" style="width:100px;">{{ number_format($ctsDiasMonto, 2) }}</td>
        </tr>
        <tr>
            <td colspan="5"></td>
            <td style="text-align:right;font-weight:700;">TOTAL CTS</td>
            <td class="result" style="width:100px;border-top:1.5px solid #1a1a1a;">{{ number_format($liquidacion->cts_trunca, 2) }}</td>
        </tr>
    </table>

    <div class="total-seccion clearfix">
        <span class="tsl">TOTAL CTS POR PAGAR</span>
        <span class="tsr">S/ {{ number_format($liquidacion->cts_trunca, 2) }}</span>
    </div>
    @endif

    {{-- ═══ 3. VACACIONES TRUNCAS ═══ --}}
    @php
        $vacBruto = (float) $liquidacion->vacaciones_truncas;
        $vacNoGozadas = (float) $liquidacion->vacaciones_no_gozadas;
        $baseVac = (float) ($liquidacion->vacaciones_base ?: $liquidacion->remuneracion_computable);
    @endphp
    @if($vacBruto > 0 || $vacNoGozadas > 0)
    <div class="seccion">3.- VACACIONES TRUNCAS:</div>

    @php
        $vacMesesMonto = round(($baseVac / 12) * $liquidacion->vacaciones_truncas_meses, 2);
        $vacDiasMonto  = round(($baseVac / 360) * $liquidacion->vacaciones_truncas_dias, 2);
    @endphp

    <table class="formula-table" style="margin-top:4px;">
        <tr>
            <td class="num" style="width:85px;">{{ number_format($baseVac, 2) }}</td>
            <td class="op">÷</td>
            <td style="width:30px;text-align:center;">12</td>
            <td class="op">X</td>
            <td class="periodo-box" style="width:50px;">{{ $liquidacion->vacaciones_truncas_meses }}</td>
            <td>&nbsp;MESES</td>
            <td class="result" style="width:100px;">{{ number_format($vacMesesMonto, 2) }}</td>
        </tr>
        <tr>
            <td class="num" style="width:85px;">{{ number_format($baseVac, 2) }}</td>
            <td class="op">÷</td>
            <td style="width:30px;text-align:center;">12</td>
            <td class="op">÷</td>
            <td style="text-align:center;">30</td>
            <td>
                <table style="border-collapse:collapse;display:inline-table;">
                    <tr>
                        <td style="padding:0;">X &nbsp;</td>
                        <td class="gray-box" style="padding:1px 6px;">{{ $liquidacion->vacaciones_truncas_dias }}</td>
                        <td style="padding:0;">&nbsp;DIAS</td>
                    </tr>
                </table>
            </td>
            <td class="result" style="width:100px;">{{ number_format($vacDiasMonto, 2) }}</td>
        </tr>
    </table>

    @if($liquidacion->vacaciones_descuento_pension > 0)
    <table class="formula-table" style="margin-top:2px;">
        <tr>
            <td colspan="2"></td>
            <td style="font-weight:700;text-align:center;">{{ $pensionInfo['tipo'] ?? 'ONP' }}</td>
            <td style="text-align:center;font-weight:600;">{{ number_format($pensionInfo['tasa_total'], 2) }}%</td>
            <td class="op">X</td>
            <td style="font-weight:600;">{{ number_format($vacBruto, 2) }}</td>
            <td class="result" style="width:100px;color:#dc2626;">({{ number_format($liquidacion->vacaciones_descuento_pension, 2) }})</td>
        </tr>
    </table>
    <table class="formula-table">
        <tr>
            <td colspan="6"></td>
            <td class="result" style="width:100px;border-top:1px solid #1a1a1a;font-size:10px;background-color:#d1fae5;">{{ number_format($liquidacion->vacaciones_neto, 2) }}</td>
        </tr>
    </table>
    @endif

    {{-- Box de pensión --}}
    <table style="width:100%;margin-top:2px;">
        <tr>
            <td style="vertical-align:top;width:50%;">
                <table class="pension-box" style="width:200px;">
                    <tr class="header-row">
                        <td><strong>Seleccione entre</strong></td>
                        <td style="text-align:center;">{{ $pensionInfo['tipo'] === 'AFP' ? '◉ AFP' : '○ AFP' }}</td>
                        <td style="text-align:center;">{{ $pensionInfo['tipo'] === 'ONP' ? '◉ ONP' : '○ ONP' }}</td>
                    </tr>
                    <tr>
                        <td>Fondo Pensión</td>
                        <td style="text-align:right;">{{ number_format($pensionInfo['aporte'], 2) }}%</td>
                        <td style="text-align:right;">-</td>
                    </tr>
                    <tr>
                        <td>Comisión variable</td>
                        <td style="text-align:right;">{{ $pensionInfo['comision'] > 0 ? number_format($pensionInfo['comision'], 2).'%' : '' }}</td>
                        <td style="text-align:right;">-</td>
                    </tr>
                    <tr>
                        <td>Prima de Seguro</td>
                        <td style="text-align:right;">{{ $pensionInfo['seguro'] > 0 ? number_format($pensionInfo['seguro'], 2).'%' : '' }}</td>
                        <td style="text-align:right;">-</td>
                    </tr>
                    <tr class="total-afp">
                        <td>AFP</td>
                        <td style="text-align:right;">{{ number_format($pensionInfo['aporte'] + $pensionInfo['comision'] + $pensionInfo['seguro'], 2) }}%</td>
                        <td style="text-align:right;">{{ $pensionInfo['tipo'] === 'AFP' ? number_format($liquidacion->vacaciones_descuento_pension, 2) : '-' }}</td>
                    </tr>
                    <tr class="total-onp">
                        <td><strong>ONP</strong></td>
                        <td style="text-align:right;"><strong>13.00%</strong></td>
                        <td style="text-align:right;"><strong>{{ $pensionInfo['tipo'] === 'ONP' ? number_format($liquidacion->vacaciones_descuento_pension, 2) : '-' }}</strong></td>
                    </tr>
                </table>
            </td>
            <td style="vertical-align:bottom;">
                <div class="total-seccion clearfix" style="margin-top:0;">
                    <span class="tsl">TOTAL VACACIONES A PAGAR</span>
                    <span class="tsr">S/ {{ number_format($liquidacion->vacaciones_neto, 2) }}</span>
                </div>
            </td>
        </tr>
    </table>
    @endif

    {{-- ═══ 4. GRATIFICACIONES TRUNCAS ═══ --}}
    @if($liquidacion->gratificacion_trunca > 0)
    <div class="seccion">4.- GRATIFICACIONES TRUNCAS:</div>

    <table class="calc-table" style="margin-bottom:1px;">
        <tr>
            <td style="width:70px;"><strong>Periodo<br>de calculo</strong></td>
            <td colspan="3"><strong>{{ $gratNombre ?? 'GRATIFICACIÓN' }}</strong><br>{{ $gratDesde->format('d/m/Y') }} &nbsp;&nbsp;&nbsp; {{ $gratHasta->format('d/m/Y') }}</td>
        </tr>
    </table>
    <div class="seccion-info">{{ strtoupper($gratNombre ?? 'GRATIFICACIÓN') }} CALCULADA DESDE {{ $gratDesde->format('d/m/Y') }} hasta {{ $liquidacion->fecha_cese->format('d/m/Y') }}</div>

    @php
        $gratBase = (float) ($liquidacion->vacaciones_base ?: $liquidacion->remuneracion_computable);
        $gratMesesMonto = round(($gratBase / 6) * $liquidacion->gratificacion_meses, 2);
        $gratDiasMonto  = 0; // Los días NO computan para gratificaciones truncas por ley
    @endphp

    <table class="formula-table">
        <tr>
            <td class="num" style="width:85px;">{{ number_format($gratBase, 2) }}</td>
            <td class="op">÷</td>
            <td style="width:30px;text-align:center;">6</td>
            <td class="op">X</td>
            <td class="periodo-box" style="width:50px;">{{ $liquidacion->gratificacion_meses }}</td>
            <td>&nbsp;MESES</td>
            <td class="result" style="width:100px;">{{ number_format($gratMesesMonto, 2) }}</td>
        </tr>
        <tr>
            <td class="num" style="width:85px;">{{ number_format($gratBase, 2) }}</td>
            <td class="op">÷</td>
            <td style="width:30px;text-align:center;">6</td>
            <td class="op">÷</td>
            <td style="text-align:center;">30</td>
            <td>
                <table style="border-collapse:collapse;display:inline-table;">
                    <tr>
                        <td style="padding:0;">X &nbsp;</td>
                        <td class="gray-box" style="padding:1px 6px;">{{ $liquidacion->gratificacion_dias }}</td>
                        <td style="padding:0;">&nbsp;DÍAS</td>
                    </tr>
                </table>
            </td>
            <td class="result" style="width:100px;">0.00</td>
        </tr>
        <tr>
            <td colspan="5"></td>
            <td></td>
            <td class="result" style="width:100px;border-top:1px solid #1a1a1a;font-size:10px;">{{ number_format($liquidacion->gratificacion_trunca, 2) }}</td>
        </tr>
    </table>

    <div class="total-seccion clearfix">
        <span class="tsl">TOTAL GRATIFICACIÓN A PAGAR</span>
        <span class="tsr">S/ {{ number_format($liquidacion->gratificacion_trunca, 2) }}</span>
    </div>
    @endif

    {{-- ═══ 5. BONIFICACIÓN ESPECIAL ═══ --}}
    @if($liquidacion->bonif_extraordinaria > 0)
    <div class="seccion">5.- BONIFICACION ESPECIAL:</div>

    <table class="formula-table" style="margin-top:2px;">
        <tr>
            <td></td>
            <td class="periodo-box" style="width:80px;">{{ number_format($liquidacion->gratificacion_trunca, 2) }}</td>
            <td class="op">X</td>
            <td style="text-align:center;font-weight:600;">9%</td>
            <td></td>
            <td class="result" style="width:100px;background-color:#d1fae5;">{{ number_format($liquidacion->bonif_extraordinaria, 2) }}</td>
        </tr>
    </table>
    <div class="total-bonif clearfix" style="margin-top:3px;">
        <span class="tsl">BONIFICACION ESPECIAL A PAGAR</span>
        <span class="tsr">{{ number_format($liquidacion->bonif_extraordinaria, 2) }}</span>
    </div>
    @endif

    {{-- ═══ 6. INDEMNIZACIÓN (si aplica) ═══ --}}
    @if($liquidacion->indemnizacion > 0)
    <div class="seccion">6.- INDEMNIZACIÓN POR DESPIDO ARBITRARIO:</div>
    <table class="calc-table" style="margin-top:2px;">
        <tr>
            <td style="padding-left:40px;">1.5 × Remuneración Computable × Tiempo de Servicio</td>
            <td class="money" style="width:120px;">{{ number_format($liquidacion->indemnizacion, 2) }}</td>
        </tr>
    </table>
    <div class="total-seccion clearfix">
        <span class="tsl">TOTAL INDEMNIZACIÓN A PAGAR</span>
        <span class="tsr">S/ {{ number_format($liquidacion->indemnizacion, 2) }}</span>
    </div>
    @endif

    {{-- ═══ 7. OTROS INGRESOS ═══ --}}
    @if(($liquidacion->otros_ingresos ?? 0) > 0)
    <div class="seccion" style="background-color:#15803d;">7.- OTROS INGRESOS:</div>
    <table class="calc-table" style="margin-top:2px;">
        <tr>
            <td style="padding-left:40px;">{{ $liquidacion->otros_ingresos_descripcion ?: 'Ingresos adicionales' }}</td>
            <td class="money" style="width:120px;">{{ number_format($liquidacion->otros_ingresos, 2) }}</td>
        </tr>
        @if(($liquidacion->otros_ingresos_descuento_pension ?? 0) > 0)
        @php
            $otrosDescPensionPct = $liquidacion->otros_ingresos > 0
                ? number_format(($liquidacion->otros_ingresos_descuento_pension / $liquidacion->otros_ingresos) * 100, 2)
                : '0.00';
            $otrosIngresosNeto = (float)$liquidacion->otros_ingresos - (float)($liquidacion->otros_ingresos_descuento_pension ?? 0);
        @endphp
        <tr>
            <td style="padding-left:40px;color:#dc2626;">Descuento {{ $pensionInfo['tipo'] ?? 'AFP/ONP' }} ({{ $otrosDescPensionPct }}%)</td>
            <td class="money" style="width:120px;color:#dc2626;">({{ number_format($liquidacion->otros_ingresos_descuento_pension, 2) }})</td>
        </tr>
        <tr>
            <td colspan="2">
                <table class="formula-table"><tr>
                    <td colspan="6"></td>
                    <td class="result" style="width:100px;border-top:1px solid #1a1a1a;font-size:10px;background-color:#d1fae5;">{{ number_format($otrosIngresosNeto, 2) }}</td>
                </tr></table>
            </td>
        </tr>
        @endif
    </table>
    <div class="total-seccion clearfix" style="background-color:#15803d;">
        <span class="tsl">TOTAL OTROS INGRESOS A PAGAR</span>
        <span class="tsr">S/ {{ number_format(isset($otrosIngresosNeto) ? $otrosIngresosNeto : ($liquidacion->otros_ingresos ?? 0), 2) }}</span>
    </div>
    @endif

    {{-- ═══ DESCUENTOS ═══ --}}
    @if($liquidacion->adelantos_pendientes > 0 || $liquidacion->otros_descuentos > 0)
    <div class="seccion" style="background-color:#dc2626;">DESCUENTOS:</div>
    <table class="calc-table">
        @if($liquidacion->adelantos_pendientes > 0)
        <tr>
            <td style="padding-left:40px;">Adelantos/Préstamos pendientes</td>
            <td class="money" style="width:120px;color:#dc2626;">- {{ number_format($liquidacion->adelantos_pendientes, 2) }}</td>
        </tr>
        @endif
        @if($liquidacion->otros_descuentos > 0)
        <tr>
            <td style="padding-left:40px;">Otros descuentos</td>
            <td class="money" style="width:120px;color:#dc2626;">- {{ number_format($liquidacion->otros_descuentos, 2) }}</td>
        </tr>
        @endif
    </table>
    @endif

    {{-- ═══ TOTAL FINAL ═══ --}}
    <div style="border-top:2px double #1a1a1a;margin-top:5px;"></div>
    <div class="total-final clearfix">
        <span class="tfl">TOTAL A RECIBIR POR CONCEPTO DE LIQUIDACIÓN</span>
        <span class="tfr">S/ {{ number_format($liquidacion->total_neto, 2) }}</span>
    </div>

    {{-- ═══ FIRMA ═══ --}}
    <div class="firma-section">
        <p><strong>{{ strtoupper($empleado->apellidos) }}, {{ $empleado->nombres }}</strong></p>
        <p>FIRMO LA PRESENTE COMO CONSTANCIA DE HABER RECIBIDO LA INTEGRIDAD DE MI LIQUIDACION DE BENEFICIOS SOCIALES DE CONFORMIDAD AL D.LEG. Nº 650 Y NO TENIENDO NADA QUE RECLAMAR</p>
        @php
            setlocale(LC_TIME, 'es_ES.UTF-8', 'es_ES', 'esp');
            $meses_esp = ['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
            $dias_esp  = ['domingo','lunes','martes','miércoles','jueves','viernes','sábado'];
            $hoy = now();
            $diaSemana = $dias_esp[$hoy->dayOfWeek];
            $mesNombre = $meses_esp[$hoy->month - 1];
            $fechaTexto = "{$diaSemana}, {$hoy->day} de {$mesNombre} de {$hoy->year}";
        @endphp
        <p>{{ $fechaTexto }}</p>

        <div class="firma-line">
            <span class="firma-nombre">{{ strtoupper($empleado->apellidos) }}, {{ $empleado->nombres }}</span><br>
            <span class="firma-dni">DNI: &nbsp; {{ $empleado->dni }}</span>
        </div>
    </div>

    <div class="footer" style="margin-top:5px;">
        Documento generado el {{ now()->format('d/m/Y H:i') }} — Sistema de Planillas {{ $config['empresa_nombre'] ?? '' }}
        @if($liquidacion->aprobado_por)
            | Aprobado por: {{ $liquidacion->aprobadoPor->name ?? 'N/A' }}
        @endif
    </div>
</div>
</body>
</html>
