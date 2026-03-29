<?php

namespace App\Services;

use App\Models\Empleado;
use App\Models\Gratificacion;
use App\Models\Periodo;
use Carbon\Carbon;

class GratificacionService
{
    /**
     * Calcular y registrar gratificación para un empleado
     *
     * @param Empleado $empleado
     * @param string $tipo 'JULIO' o 'DICIEMBRE'
     * @param int $anio
     * @return Gratificacion
     */
    public function calcularGratificacion(Empleado $empleado, string $tipo, int $anio): Gratificacion
    {
        // Determinar el semestre correspondiente
        // Julio: enero - junio
        // Diciembre: julio - diciembre
        $mesInicio = $tipo === 'JULIO' ? 1 : 7;
        $mesFin = $tipo === 'JULIO' ? 6 : 12;
        $mesPago = $tipo === 'JULIO' ? 7 : 12;

        // Calcular meses laborados en el semestre
        $mesesLaborados = $this->calcularMesesLaborados($empleado, $mesInicio, $mesFin, $anio);

        // Remuneración computable = Sueldo Base + Asig.Familiar + Bono Regular
        $remComputable = (float)($empleado->sueldo_base ?? 0)
            + (float)($empleado->val_asig_familiar ?? 0)
            + (float)($empleado->bono_regular ?? 0);

        // Monto de gratificación proporcional
        // (remuneración computable / 6) × meses laborados
        $montoGratificacion = ($remComputable / 6) * $mesesLaborados;

        // Bonificación Extraordinaria del 9% (Ley 30334)
        // Exonerada de aportes, pero sí tributa para 5ta categoría
        $bonifExtraordinaria = $montoGratificacion * 0.09;

        // Total a pagar
        $total = $montoGratificacion + $bonifExtraordinaria;

        // Obtener o crear periodo
        $periodo = Periodo::obtenerOCrear($mesPago, $anio);

        // Guardar o actualizar
        return Gratificacion::updateOrCreate(
            [
                'empleado_id' => $empleado->id,
                'tipo' => $tipo,
                'anio' => $anio,
            ],
            [
                'periodo_id' => $periodo->id,
                'meses_laborados' => $mesesLaborados,
                'remuneracion_computable' => round($remComputable, 2),
                'monto_gratificacion' => round($montoGratificacion, 2),
                'bonif_extraordinaria' => round($bonifExtraordinaria, 2),
                'total' => round($total, 2),
            ]
        );
    }

    /**
     * Calcular gratificaciones para TODOS los empleados vigentes
     *
     * @param string $tipo 'JULIO' o 'DICIEMBRE'
     * @param int $anio
     * @return array Resumen del cálculo
     */
    public function calcularTodas(string $tipo, int $anio): array
    {
        $empleados = Empleado::vigentes()->get();
        $resultados = [];
        $totalMonto = 0;

        foreach ($empleados as $empleado) {
            $gratificacion = $this->calcularGratificacion($empleado, $tipo, $anio);
            $resultados[] = $gratificacion;
            $totalMonto += (float) $gratificacion->total;
        }

        return [
            'tipo' => $tipo,
            'anio' => $anio,
            'total_empleados' => count($resultados),
            'total_monto' => round($totalMonto, 2),
            'gratificaciones' => $resultados,
        ];
    }

    /**
     * Calcular cuántos meses completos trabajó el empleado en el semestre
     */
    private function calcularMesesLaborados(Empleado $empleado, int $mesInicio, int $mesFin, int $anio): int
    {
        $fechaIngreso = $empleado->fecha_ingreso;
        $fechaCese = $empleado->fecha_cese;

        $meses = 0;

        for ($m = $mesInicio; $m <= $mesFin; $m++) {
            $inicioMes = Carbon::create($anio, $m, 1);
            $finMes = $inicioMes->copy()->endOfMonth();

            // Si el empleado ingresó después del fin del mes, no cuenta
            if ($fechaIngreso && $fechaIngreso->gt($finMes)) {
                continue;
            }

            // Si el empleado fue cesado antes del inicio del mes, no cuenta
            if ($fechaCese && $fechaCese->lt($inicioMes)) {
                continue;
            }

            // El empleado estuvo activo en este mes
            $meses++;
        }

        return min($meses, 6); // Máximo 6 meses
    }

    /**
     * Obtener gratificaciones de un empleado para un año
     */
    public function obtenerDelEmpleado(int $empleadoId, int $anio): array
    {
        $julio = Gratificacion::delEmpleado($empleadoId, 'JULIO', $anio);
        $diciembre = Gratificacion::delEmpleado($empleadoId, 'DICIEMBRE', $anio);

        return [
            'julio' => $julio,
            'diciembre' => $diciembre,
        ];
    }

    /**
     * Marcar gratificación como pagada
     */
    public function marcarPagada(int $gratificacionId): Gratificacion
    {
        $gratificacion = Gratificacion::findOrFail($gratificacionId);
        $gratificacion->update([
            'pagado' => true,
            'fecha_pago' => now(),
        ]);

        return $gratificacion;
    }
}
