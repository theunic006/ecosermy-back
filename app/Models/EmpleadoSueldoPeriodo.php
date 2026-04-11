<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmpleadoSueldoPeriodo extends Model
{
    protected $table = 'empleado_sueldo_periodo';

    protected $fillable = [
        'empleado_id',
        'periodo_id',
        'sueldo_base',
        'contrato_historial_id',
    ];

    protected $casts = [
        'sueldo_base' => 'float',
    ];

    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class);
    }

    public function periodo(): BelongsTo
    {
        return $this->belongsTo(Periodo::class);
    }

    public function contratoHistorial(): BelongsTo
    {
        return $this->belongsTo(ContratoHistorial::class);
    }

    /**
     * Registra/actualiza el sueldo de un empleado en todos los periodos
     * que están dentro del rango [fecha_inicio, fecha_fin] del contrato.
     *
     * @param  int         $empleadoId
     * @param  float       $sueldo
     * @param  string      $fechaInicio  'Y-m-d'
     * @param  string|null $fechaFin     'Y-m-d' o null (indefinido)
     * @param  int|null    $contratoHistorialId
     */
    public static function sincronizarDesdeContrato(
        int    $empleadoId,
        float  $sueldo,
        string $fechaInicio,
        ?string $fechaFin,
        ?int   $contratoHistorialId = null
    ): void {
        $inicio = \Carbon\Carbon::parse($fechaInicio);
        // Si no hay fecha_fin usamos diciembre del año de inicio como límite
        $fin = $fechaFin
            ? \Carbon\Carbon::parse($fechaFin)
            : \Carbon\Carbon::create($inicio->year, 12, 31);

        // Obtener todos los periodos que quedan dentro del rango
        $periodos = \App\Models\Periodo::where(function ($q) use ($inicio, $fin) {
            // El periodo cubre el mes si: primer día del mes <= fecha_fin del contrato
            //                            Y  último día del mes >= fecha_inicio del contrato
            $q->whereRaw('LAST_DAY(CONCAT(anio,\'-\',LPAD(mes,2,\'0\'),\'-01\')) >= ?', [$inicio->format('Y-m-d')])
              ->whereRaw('CONCAT(anio,\'-\',LPAD(mes,2,\'0\'),\'-01\') <= ?', [$fin->format('Y-m-d')]);
        })->get();

        foreach ($periodos as $periodo) {
            static::updateOrCreate(
                [
                    'empleado_id' => $empleadoId,
                    'periodo_id'  => $periodo->id,
                ],
                [
                    'sueldo_base'           => $sueldo,
                    'contrato_historial_id' => $contratoHistorialId,
                ]
            );
        }
    }
}
