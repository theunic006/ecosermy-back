<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\RegistraActividad;

class Liquidacion extends Model
{
    use RegistraActividad;

    protected static string $logModulo = 'liquidaciones';
    protected $table = 'liquidaciones';

    protected $fillable = [
        'empleado_id', 'fecha_cese', 'fecha_ingreso', 'motivo_cese', 'tipo_contrato',
        'remuneracion_basica', 'asignacion_familiar', 'bono_regular', 'prom_gratificacion', 'remuneracion_computable',
        // Tiempo de servicios
        'tiempo_servicio_anos', 'tiempo_servicio_meses', 'tiempo_servicio_dias',
        // CTS
        'cts_meses', 'cts_dias', 'cts_trunca',
        // Vacaciones
        'vacaciones_dias_pendientes', 'vacaciones_no_gozadas',
        'vacaciones_truncas_meses', 'vacaciones_truncas_dias', 'vacaciones_truncas',
        'vacaciones_base', 'vacaciones_descuento_pension', 'vacaciones_neto',
        'incluir_vacaciones_pendientes', 'vacaciones_dias_disponibles', 'vacaciones_periodos_pendientes',
        // Gratificación
        'gratificacion_semestre', 'gratificacion_meses', 'gratificacion_dias',
        'gratificacion_trunca', 'bonif_extraordinaria',
        // Indemnización y totales
        'aplica_indemnizacion', 'indemnizacion',
        'total_ingresos', 'adelantos_pendientes', 'otros_descuentos',
        'otros_ingresos', 'otros_ingresos_descripcion', 'otros_ingresos_descuento_pension',
        'total_descuentos', 'total_neto',
        'estado', 'creado_por', 'aprobado_por', 'fecha_aprobacion', 'observaciones',
    ];

    protected $casts = [
        'fecha_cese' => 'date',
        'fecha_ingreso' => 'date',
        'fecha_aprobacion' => 'datetime',
        'remuneracion_basica' => 'decimal:2',
        'asignacion_familiar' => 'decimal:2',
        'bono_regular' => 'decimal:2',
        'prom_gratificacion' => 'decimal:2',
        'remuneracion_computable' => 'decimal:2',
        'cts_trunca' => 'decimal:2',
        'vacaciones_no_gozadas' => 'decimal:2',
        'vacaciones_truncas' => 'decimal:2',
        'vacaciones_base' => 'decimal:2',
        'vacaciones_descuento_pension' => 'decimal:2',
        'vacaciones_neto' => 'decimal:2',
        'gratificacion_trunca' => 'decimal:2',
        'bonif_extraordinaria' => 'decimal:2',
        'indemnizacion' => 'decimal:2',
        'total_ingresos' => 'decimal:2',
        'adelantos_pendientes' => 'decimal:2',
        'otros_descuentos' => 'decimal:2',
        'otros_ingresos' => 'decimal:2',
        'otros_ingresos_descuento_pension' => 'decimal:2',
        'total_descuentos' => 'decimal:2',
        'total_neto' => 'decimal:2',
        'aplica_indemnizacion' => 'boolean',
        'cts_meses' => 'integer',
        'cts_dias' => 'integer',
        'vacaciones_dias_pendientes' => 'integer',
        'vacaciones_truncas_meses' => 'integer',
        'vacaciones_truncas_dias' => 'integer',
        'vacaciones_dias_disponibles' => 'integer',
        'gratificacion_meses' => 'integer',
        'gratificacion_dias' => 'integer',
        'tiempo_servicio_anos' => 'integer',
        'tiempo_servicio_meses' => 'integer',
        'tiempo_servicio_dias' => 'integer',
        'incluir_vacaciones_pendientes' => 'boolean',
        'vacaciones_periodos_pendientes' => 'json',
    ];

    // ===== Relaciones =====
    public function empleado()    { return $this->belongsTo(Empleado::class); }
    public function creadoPor()   { return $this->belongsTo(\App\Models\User::class, 'creado_por'); }
    public function aprobadoPor() { return $this->belongsTo(\App\Models\User::class, 'aprobado_por'); }
    public function detalles()    { return $this->hasMany(LiquidacionDetalle::class); }

    // ===== Scopes =====
    public function scopeDelEmpleado($query, int $empleadoId)
    {
        return $query->where('empleado_id', $empleadoId);
    }

    public function scopeEstado($query, string $estado)
    {
        return $query->where('estado', $estado);
    }

    // ===== Helpers =====
    public function recalcularTotales(): void
    {
        $ingresos = $this->detalles()->where('tipo', 'INGRESO')->sum('monto');
        $descuentos = $this->detalles()->where('tipo', 'DESCUENTO')->sum('monto');

        $this->total_ingresos = round($ingresos, 2);
        $this->total_descuentos = round($descuentos, 2);
        $this->total_neto = round($ingresos - $descuentos, 2);
        $this->save();
    }
}
