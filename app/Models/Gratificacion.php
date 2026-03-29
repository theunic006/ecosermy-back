<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Gratificacion extends Model
{
    protected $table = 'gratificaciones';

    protected $fillable = [
        'empleado_id', 'periodo_id', 'tipo', 'anio',
        'meses_laborados', 'remuneracion_computable',
        'monto_gratificacion', 'bonif_extraordinaria', 'total',
        'pagado', 'fecha_pago', 'observaciones',
    ];

    protected $casts = [
        'remuneracion_computable' => 'decimal:2',
        'monto_gratificacion' => 'decimal:2',
        'bonif_extraordinaria' => 'decimal:2',
        'total' => 'decimal:2',
        'pagado' => 'boolean',
        'fecha_pago' => 'date',
    ];

    public function empleado()
    {
        return $this->belongsTo(Empleado::class);
    }

    public function periodo()
    {
        return $this->belongsTo(Periodo::class);
    }

    /**
     * Obtener gratificación de un empleado para un tipo y año
     */
    public static function delEmpleado(int $empleadoId, string $tipo, int $anio): ?self
    {
        return self::where('empleado_id', $empleadoId)
            ->where('tipo', $tipo)
            ->where('anio', $anio)
            ->first();
    }
}
