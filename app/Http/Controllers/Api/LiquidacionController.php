<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Empleado;
use App\Models\Liquidacion;
use App\Services\LiquidacionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class LiquidacionController extends Controller
{
    protected LiquidacionService $service;

    public function __construct(LiquidacionService $service)
    {
        $this->service = $service;
    }

    /**
     * Listar liquidaciones con filtros
     */
    public function index(Request $request): JsonResponse
    {
        $query = Liquidacion::with(['empleado.sistemaPension', 'creadoPor', 'aprobadoPor'])
            ->orderBy('created_at', 'desc');

        if ($request->has('estado') && $request->estado) {
            $query->where('estado', $request->estado);
        }

        if ($request->has('empleado_id') && $request->empleado_id) {
            $query->where('empleado_id', $request->empleado_id);
        }

        return response()->json($query->get());
    }

    /**
     * Ver detalle de una liquidación
     */
    public function show(int $id): JsonResponse
    {
        $liquidacion = Liquidacion::with(['empleado.cargo', 'empleado.area', 'empleado.sistemaPension', 'detalles', 'creadoPor', 'aprobadoPor'])
            ->findOrFail($id);

        return response()->json($liquidacion);
    }

    /**
     * Calcular liquidación para un empleado
     */
    public function calcular(Request $request): JsonResponse
    {
        $request->validate([
            'empleado_id'                => 'required|exists:empleados,id',
            'motivo_cese'                => 'required|in:RENUNCIA,DESPIDO,MUTUO_ACUERDO,FIN_CONTRATO,JUBILACION',
            'fecha_cese'                 => 'required|date',
            'otros_descuentos'           => 'nullable|numeric|min:0',
            'prom_gratificacion'         => 'nullable|numeric|min:0',
            'otros_ingresos'             => 'nullable|numeric|min:0',
            'otros_ingresos_descripcion' => 'nullable|string|max:255',
            'incluir_vacaciones_pendientes' => 'nullable|boolean',
            'vacaciones_dias_pendientes'    => 'nullable|integer|min:0',
        ]);

        try {
            $empleado = Empleado::with(['cargo', 'area', 'sistemaPension'])->findOrFail($request->empleado_id);

            $liquidacion = $this->service->calcular(
                $empleado,
                $request->motivo_cese,
                $request->fecha_cese,
                (float) ($request->otros_descuentos   ?? 0),
                (float) ($request->prom_gratificacion ?? 0),
                (float) ($request->otros_ingresos     ?? 0),
                (string) ($request->otros_ingresos_descripcion ?? ''),
                (bool) ($request->incluir_vacaciones_pendientes ?? true),
                $request->vacaciones_dias_pendientes ?? null
            );

            $liquidacion->load('empleado.sistemaPension');
            return response()->json([
                'message' => 'Liquidación calculada correctamente',
                'data'    => $liquidacion,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error al calcular liquidación: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Actualizar campos editables (ajustes manuales)
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $liquidacion = Liquidacion::findOrFail($id);

        if ($liquidacion->estado !== 'BORRADOR') {
            return response()->json(['message' => 'Solo se pueden editar liquidaciones en borrador'], 422);
        }

        $request->validate([
            'vacaciones_dias_pendientes' => 'nullable|integer|min:0',
            'vacaciones_no_gozadas'      => 'nullable|numeric|min:0',
            'otros_descuentos'           => 'nullable|numeric|min:0',
            'otros_ingresos'             => 'nullable|numeric|min:0',
            'otros_ingresos_descripcion' => 'nullable|string|max:255',
            'observaciones'              => 'nullable|string',
        ]);

        // Actualizar campos editables
        $campos = $request->only([
            'vacaciones_dias_pendientes', 'vacaciones_no_gozadas',
            'otros_descuentos', 'otros_ingresos', 'otros_ingresos_descripcion', 'observaciones',
        ]);

        $liquidacion->update($campos);

        // Recalcular totales
        if (isset($campos['vacaciones_no_gozadas']) || isset($campos['otros_descuentos']) || isset($campos['otros_ingresos']) || isset($campos['otros_ingresos_descripcion'])) {
            // Cargar sistema de pensión para recalcular descuento sobre otros ingresos
            $liquidacion->load('empleado.sistemaPension');
            $sistema          = $liquidacion->empleado?->sistemaPension;
            $otrosIngresosVal = (float) $liquidacion->otros_ingresos;

            $tasaOtros = 0.0;
            if ($sistema && $otrosIngresosVal > 0) {
                if ($sistema->tipo === 'ONP') {
                    $tasaOtros = (float)($sistema->aporte ?? 13) / 100;
                } else {
                    $tasaOtros = (
                        (float)($sistema->aporte   ?? 10) +
                        (float)($sistema->comision ?? 0) +
                        (float)($sistema->seguro   ?? 0)
                    ) / 100;
                }
            }
            $otrosDescPension = round($otrosIngresosVal * $tasaOtros, 2);

            $ingresos = (float) $liquidacion->cts_trunca
                + (float) $liquidacion->vacaciones_no_gozadas
                + (float) $liquidacion->vacaciones_truncas
                + (float) $liquidacion->gratificacion_trunca
                + (float) $liquidacion->bonif_extraordinaria
                + (float) $liquidacion->indemnizacion
                + $otrosIngresosVal;

            $descuentos = (float) $liquidacion->adelantos_pendientes
                + (float) $liquidacion->otros_descuentos
                + (float) ($liquidacion->vacaciones_descuento_pension ?? 0)
                + $otrosDescPension;

            $liquidacion->update([
                'otros_ingresos_descuento_pension' => $otrosDescPension,
                'total_ingresos'                   => round($ingresos, 2),
                'total_descuentos'                 => round($descuentos, 2),
                'total_neto'                       => round($ingresos - $descuentos, 2),
            ]);

            // Regenerar detalles
            $this->regenerarDetalles($liquidacion);
        }

        return response()->json([
            'message' => 'Liquidación actualizada',
            'data'    => $liquidacion->fresh(['empleado.sistemaPension', 'detalles']),
        ]);
    }

    /**
     * Aprobar liquidación
     */
    public function aprobar(int $id): JsonResponse
    {
        try {
            $liquidacion = Liquidacion::findOrFail($id);

            if ($liquidacion->estado !== 'BORRADOR') {
                return response()->json(['message' => 'Solo se pueden aprobar liquidaciones en borrador'], 422);
            }

            $result = $this->service->aprobar($liquidacion);

            return response()->json([
                'message' => 'Liquidación aprobada correctamente',
                'data'    => $result,
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Marcar como pagada
     */
    public function pagar(int $id): JsonResponse
    {
        try {
            $liquidacion = Liquidacion::findOrFail($id);

            if ($liquidacion->estado !== 'APROBADO') {
                return response()->json(['message' => 'Solo se pueden pagar liquidaciones aprobadas'], 422);
            }

            $result = $this->service->marcarPagada($liquidacion);

            return response()->json([
                'message' => 'Liquidación marcada como pagada',
                'data'    => $result,
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Eliminar liquidación (borradores, aprobadas y pagadas)
     */
    public function destroy(int $id): JsonResponse
    {
        $liquidacion = Liquidacion::findOrFail($id);

        if (!in_array($liquidacion->estado, ['BORRADOR', 'APROBADO', 'PAGADO'])) {
            return response()->json(['message' => 'Solo se pueden eliminar liquidaciones en borrador, aprobadas o pagadas'], 422);
        }

        $liquidacion->detalles()->delete();
        $liquidacion->delete();

        return response()->json(['message' => 'Liquidación eliminada']);
    }

    /**
     * Generar PDF de liquidación
     */
    public function generarPDF(Request $request, int $id)
    {
        // Autenticar manualmente con token de query string (window.open no envía headers)
        $token = $request->query('token');
        if (!$token) {
            abort(401, 'Token requerido');
        }

        $accessToken = \Laravel\Sanctum\PersonalAccessToken::findToken($token);
        if (!$accessToken || !$accessToken->tokenable) {
            abort(401, 'Token inválido');
        }

        $liquidacion = Liquidacion::with([
            'empleado.cargo', 'empleado.area', 'empleado.sistemaPension',
            'detalles', 'aprobadoPor',
        ])->findOrFail($id);

        $config = [
            'empresa_nombre'    => \App\Models\Configuracion::obtener('empresa_nombre', 'EMPRESA'),
            'empresa_ruc'       => \App\Models\Configuracion::obtener('empresa_ruc', ''),
            'empresa_direccion' => \App\Models\Configuracion::obtener('empresa_direccion', ''),
        ];

        // ── Calcular períodos de CTS ─────────────────────────────────────
        $fechaCese = $liquidacion->fecha_cese;
        $fechaIngreso = $liquidacion->fecha_ingreso;
        $mesCese = $fechaCese->month;

        if ($mesCese >= 5 && $mesCese <= 10) {
            $ctsDesde = \Carbon\Carbon::create($fechaCese->year, 5, 1);
            $ctsHasta = \Carbon\Carbon::create($fechaCese->year, 10, 31);
            $ctsDeposito = 'CTS A DEPOSITAR EL 15 DE NOVIEMBRE';
        } else {
            $ctsDesde = $mesCese >= 11
                ? \Carbon\Carbon::create($fechaCese->year, 11, 1)
                : \Carbon\Carbon::create($fechaCese->year - 1, 11, 1);
            $ctsHasta = $mesCese >= 11
                ? \Carbon\Carbon::create($fechaCese->year + 1, 4, 30)
                : \Carbon\Carbon::create($fechaCese->year, 4, 30);
            $ctsDeposito = 'CTS A DEPOSITAR EL 15 DE MAYO';
        }
        // Ajustar si ingresó después del inicio del semestre
        if ($fechaIngreso->gt($ctsDesde)) {
            $ctsDesde = $fechaIngreso->copy();
        }

        // ── Período de vacaciones truncas ─────────────────────────────────
        $ceseInclusive = $fechaCese->copy()->addDay();
        $anosCompletos = (int) $fechaIngreso->diffInYears($ceseInclusive);
        $vacDesde = $fechaIngreso->copy()->addYears($anosCompletos);

        // ── Período de gratificación ──────────────────────────────────────
        if ($mesCese >= 1 && $mesCese <= 6) {
            $gratDesde = \Carbon\Carbon::create($fechaCese->year, 1, 1);
            $gratHasta = \Carbon\Carbon::create($fechaCese->year, 6, 30);
            $gratNombre = 'GRATIFICACIÓN POR FIESTAS PATRIAS';
        } else {
            $gratDesde = \Carbon\Carbon::create($fechaCese->year, 7, 1);
            $gratHasta = \Carbon\Carbon::create($fechaCese->year, 12, 31);
            $gratNombre = 'GRATIFICACIÓN POR NAVIDAD';
        }

        // ── Sistema de pensión info ───────────────────────────────────────
        $sistema = $liquidacion->empleado->sistemaPension;
        $pensionInfo = [
            'tipo'      => $sistema->tipo ?? 'ONP',
            'nombre'    => $sistema ? "{$sistema->tipo} - {$sistema->nombre}" : 'AFP/ONP',
            'aporte'    => (float) ($sistema->aporte ?? 0),
            'comision'  => (float) ($sistema->comision ?? 0),
            'seguro'    => (float) ($sistema->seguro ?? 0),
            'tasa_total'=> 0,
        ];
        if ($sistema) {
            if ($sistema->tipo === 'ONP') {
                $pensionInfo['tasa_total'] = (float) ($sistema->aporte ?? 13);
            } else {
                $pensionInfo['tasa_total'] = $pensionInfo['aporte'] + $pensionInfo['comision'] + $pensionInfo['seguro'];
            }
        }

        $pdf = Pdf::loadView('liquidacion', [
            'liquidacion' => $liquidacion,
            'empleado'    => $liquidacion->empleado,
            'detalles'    => $liquidacion->detalles,
            'config'      => $config,
            'ctsDesde'    => $ctsDesde,
            'ctsHasta'    => $ctsHasta,
            'ctsDeposito' => $ctsDeposito,
            'vacDesde'    => $vacDesde,
            'gratDesde'   => $gratDesde,
            'gratHasta'   => $gratHasta,
            'gratNombre'  => $gratNombre,
            'pensionInfo' => $pensionInfo,
        ]);

        $pdf->setPaper('A4', 'portrait');

        $nombre = 'Liquidacion_' . ($liquidacion->empleado->dni ?? $liquidacion->id) . '.pdf';

        return $pdf->stream($nombre);
    }

    /**
     * Regenerar detalles tras un ajuste manual
     */
    private function regenerarDetalles(Liquidacion $liq): void
    {
        $liq->load('empleado.sistemaPension');
        $sistema = $liq->empleado?->sistemaPension;
        $pensionLabel = $sistema ? "({$sistema->tipo}) {$sistema->nombre}" : 'AFP/ONP';

        $liq->detalles()->delete();
        $detalles = [];

        if ($liq->cts_trunca > 0) {
            $detalles[] = [
                'concepto' => 'CTS Trunca', 'tipo' => 'INGRESO',
                'monto' => $liq->cts_trunca, 'base_calculo' => $liq->remuneracion_computable,
                'formula_aplicada' => "(RC/12)×{$liq->cts_meses}m + (RC/360)×{$liq->cts_dias}d | RC=S/ {$liq->remuneracion_computable}",
            ];
        }
        if ($liq->vacaciones_no_gozadas > 0) {
            $detalles[] = [
                'concepto' => 'Vacaciones no gozadas', 'tipo' => 'INGRESO',
                'monto' => $liq->vacaciones_no_gozadas, 'base_calculo' => $liq->vacaciones_base ?? $liq->remuneracion_computable,
                'dias' => $liq->vacaciones_dias_pendientes,
            ];
        }
        if ($liq->vacaciones_truncas > 0) {
            $baseVac = $liq->vacaciones_base ?? $liq->remuneracion_computable;
            $diasVac = $liq->vacaciones_truncas_dias ?? 0;
            $detalles[] = [
                'concepto' => 'Vacaciones truncas', 'tipo' => 'INGRESO',
                'monto' => $liq->vacaciones_truncas, 'base_calculo' => $baseVac,
                'formula_aplicada' => "(Base/12)×{$liq->vacaciones_truncas_meses}m + (Base/360)×{$diasVac}d | Base=S/ {$baseVac}",
            ];
        }
        if (($liq->vacaciones_descuento_pension ?? 0) > 0) {
            $tasa = ($liq->vacaciones_truncas > 0)
                ? round(($liq->vacaciones_descuento_pension / $liq->vacaciones_truncas) * 100, 2)
                : 0;
            $detalles[] = [
                'concepto' => "Descuento {$pensionLabel} — Vacaciones", 'tipo' => 'DESCUENTO',
                'monto' => $liq->vacaciones_descuento_pension, 'base_calculo' => $liq->vacaciones_truncas,
                'formula_aplicada' => "Vac. bruto S/ {$liq->vacaciones_truncas} × {$tasa}%",
            ];
        }
        if ($liq->gratificacion_trunca > 0) {
            $detalles[] = [
                'concepto' => "Gratificación trunca ({$liq->gratificacion_semestre})", 'tipo' => 'INGRESO',
                'monto' => $liq->gratificacion_trunca, 'base_calculo' => $liq->remuneracion_computable,
                'formula_aplicada' => "(RC/6)×{$liq->gratificacion_meses}m | Inafecta Ley 30334",
            ];
        }
        if ($liq->bonif_extraordinaria > 0) {
            $detalles[] = [
                'concepto' => 'Bonificación extraordinaria (9%)', 'tipo' => 'INGRESO',
                'monto' => $liq->bonif_extraordinaria, 'base_calculo' => $liq->gratificacion_trunca,
            ];
        }
        if ($liq->indemnizacion > 0) {
            $detalles[] = [
                'concepto' => 'Indemnización por despido', 'tipo' => 'INGRESO',
                'monto' => $liq->indemnizacion, 'base_calculo' => $liq->remuneracion_computable,
            ];
        }
        if ($liq->adelantos_pendientes > 0) {
            $detalles[] = ['concepto' => 'Adelantos/Préstamos pendientes', 'tipo' => 'DESCUENTO', 'monto' => $liq->adelantos_pendientes];
        }
        if ($liq->otros_descuentos > 0) {
            $detalles[] = ['concepto' => 'Otros descuentos', 'tipo' => 'DESCUENTO', 'monto' => $liq->otros_descuentos];
        }
        if (($liq->otros_ingresos ?? 0) > 0) {
            $desc = $liq->otros_ingresos_descripcion ?: 'Ingresos adicionales';
            $detalles[] = [
                'concepto' => 'Otros ingresos', 'tipo' => 'INGRESO',
                'monto' => $liq->otros_ingresos,
                'formula_aplicada' => $desc,
            ];
        }
        if (($liq->otros_ingresos_descuento_pension ?? 0) > 0) {
            $tasa = ($liq->otros_ingresos > 0)
                ? round(($liq->otros_ingresos_descuento_pension / $liq->otros_ingresos) * 100, 2)
                : 0;
            $detalles[] = [
                'concepto' => "Descuento {$pensionLabel} — Otros Ingresos", 'tipo' => 'DESCUENTO',
                'monto' => $liq->otros_ingresos_descuento_pension, 'base_calculo' => $liq->otros_ingresos,
                'formula_aplicada' => "Otros ingresos S/ {$liq->otros_ingresos} × {$tasa}%",
            ];
        }

        foreach ($detalles as $d) {
            $liq->detalles()->create($d);
        }
    }
}
