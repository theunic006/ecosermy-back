<?php

namespace App\Services;

use App\Models\Empleado;
use App\Models\Gratificacion;
use App\Models\PlanillaDetalle;
use App\Models\QuintaCategoriaConfig;
use App\Models\EmpleadoExtra;
use App\Models\Periodo;

class QuintaCategoriaService
{
    /**
     * Calcular la retención mensual de 5ta categoría para un empleado
     * Según procedimiento Art. 40° del Reglamento de la Ley del IR (Perú)
     *
     * @param Empleado $empleado
     * @param int $mes Mes actual (1-12)
     * @param int $anio Año actual
     * @param float $remBrutaMesActual Remuneración bruta del mes actual
     * @return float Retención mensual
     */
    public function calcularRetencionMensual(Empleado $empleado, int $mes, int $anio, float $remBrutaMesActual): float
    {
        // 1. Obtener configuración de UIT y tramos del año
        $config = QuintaCategoriaConfig::delAnio($anio);
        if (!$config) {
            return 0; // No hay configuración para este año
        }

        $uit = (float) $config->uit;
        $tramos = $config->tramos;

        if ($tramos->isEmpty()) {
            return 0;
        }

        // 2. Calcular Remuneración Bruta Acumulada (meses anteriores del mismo año)
        $remBrutaAcumulada = $this->obtenerRemBrutaAcumulada($empleado->id, $mes, $anio);

        // 3. Calcular Gratificaciones proyectadas (julio y diciembre)
        $gratificaciones = $this->calcularGratificacionesProyectadas($empleado, $mes, $anio, $remBrutaMesActual);

        // 4. Calcular meses restantes (incluyendo el actual)
        $mesesRestantes = 12 - $mes + 1;

        // 5. Proyectar Renta Anual
        // Renta Anual = Acumulado + (Rem.Bruta Actual × Meses Restantes) + Gratificaciones
        $rentaAnualProyectada = $remBrutaAcumulada
            + ($remBrutaMesActual * $mesesRestantes)
            + $gratificaciones;

        // 6. Calcular Renta Neta (deducir 7 UITs)
        $deduccion7UIT = 7 * $uit;
        $rentaNeta = $rentaAnualProyectada - $deduccion7UIT;

        if ($rentaNeta <= 0) {
            return 0; // No hay retención
        }

        // 7. Aplicar tasas progresivas
        $impuestoAnual = $this->calcularImpuestoProgresivo($rentaNeta, $tramos, $uit);

        // 8. Calcular retención del mes según procedimiento SUNAT (Art. 40° Reglamento)
        $divisor = $this->obtenerDivisorMes($mes);

        if ($mes <= 3) {
            // Enero-Marzo: retención = impuesto_anual / 12
            $retencionMes = $impuestoAnual / $divisor;
        } else {
            // Abril en adelante: se restan las retenciones ya realizadas
            $retencionesAcumuladas = $this->obtenerRetencionesAcumuladas($empleado->id, $mes, $anio);
            $retencionMes = ($impuestoAnual - $retencionesAcumuladas) / $divisor;
        }

        // Asegurar que no sea negativa
        // Si la retención calculada es negativa, devolver 0 (se regulariza en diciembre)
        return max(0, round($retencionMes, 2));
    }

    /**
     * Obtener la suma de Remuneraciones Brutas de meses anteriores del año
     * Usa empleado_extras.rem_bruta (fuente única de verdad por periodo)
     */
    private function obtenerRemBrutaAcumulada(int $empleadoId, int $mesActual, int $anio): float
    {
        $acumulado = EmpleadoExtra::where('empleado_id', $empleadoId)
            ->whereHas('periodo', function ($q) use ($mesActual, $anio) {
                $q->where('anio', $anio)
                  ->where('mes', '<', $mesActual);
            })
            ->sum('rem_bruta');

        return (float) $acumulado;
    }

    /**
     * Calcular gratificaciones proyectadas para el año
     * Se usan las gratificaciones reales si ya fueron calculadas,
     * caso contrario se proyectan
     */
    private function calcularGratificacionesProyectadas(Empleado $empleado, int $mes, int $anio, float $remBrutaActual): float
    {
        $totalGratificaciones = 0;

        // Gratificación de Julio
        $gratJulio = Gratificacion::delEmpleado($empleado->id, 'JULIO', $anio);
        if ($gratJulio) {
            $totalGratificaciones += (float) $gratJulio->monto_gratificacion;
        } elseif ($mes <= 7) {
            // Proyectar con rem_bruta actual (consistente con la proyección mensual)
            $totalGratificaciones += $remBrutaActual;
        }

        // Gratificación de Diciembre
        $gratDic = Gratificacion::delEmpleado($empleado->id, 'DICIEMBRE', $anio);
        if ($gratDic) {
            $totalGratificaciones += (float) $gratDic->monto_gratificacion;
        } else {
            // Proyectar con rem_bruta actual
            $totalGratificaciones += $remBrutaActual;
        }

        return $totalGratificaciones;
    }

    /**
     * Calcular impuesto con tasas progresivas
     */
    private function calcularImpuestoProgresivo(float $rentaNeta, $tramos, float $uit): float
    {
        $impuesto = 0;
        $rentaRestante = $rentaNeta;

        foreach ($tramos as $tramo) {
            $desde = (float)$tramo->desde_uit * $uit;
            $hasta = $tramo->hasta_uit !== null ? (float)$tramo->hasta_uit * $uit : PHP_FLOAT_MAX;
            $tasa = (float)$tramo->tasa / 100;

            $rangoTramo = $hasta - $desde;

            if ($rentaRestante <= 0) break;

            $montoAfecto = min($rentaRestante, $rangoTramo);
            $impuesto += $montoAfecto * $tasa;
            $rentaRestante -= $montoAfecto;
        }

        return round($impuesto, 2);
    }

    /**
     * Obtener total de retenciones de 5ta categoría ya realizadas en el año
     */
    private function obtenerRetencionesAcumuladas(int $empleadoId, int $mesActual, int $anio): float
    {
        $retencionesAcumuladas = PlanillaDetalle::whereHas('planilla', function ($q) use ($mesActual, $anio) {
            $q->where('anio', $anio)
              ->where('mes', '<', $mesActual);
        })
        ->where('empleado_id', $empleadoId)
        ->sum('quinta_categoria');

        return (float) $retencionesAcumuladas;
    }

    /**
     * Obtener el divisor según el mes para el procedimiento de retención
     * Art. 40° del Reglamento de la Ley del IR
     *
     * Enero-Marzo:   /12
     * Abril:         /9  (se deduce gratificación julio ya no se multiplica)
     * Mayo-Julio:    /8
     * Agosto:        /5
     * Sep-Nov:       /4
     * Diciembre:     /1  (regularización)
     */
    private function obtenerDivisorMes(int $mes): int
    {
        return match (true) {
            $mes >= 1 && $mes <= 3  => 12,
            $mes === 4              => 9,
            $mes >= 5 && $mes <= 7  => 8,
            $mes === 8              => 5,
            $mes >= 9 && $mes <= 11 => 4,
            $mes === 12             => 1,
            default                 => 12,
        };
    }
}
