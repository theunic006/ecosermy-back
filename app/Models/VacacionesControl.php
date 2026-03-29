<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VacacionesControl extends Model
{
    protected $table = 'vacaciones_control';

    protected $fillable = [
        'empleado_id',
        'anio_laboral',
        'periodo_inicio',
        'periodo_fin',
        'sueldo_base_referencia',
        'remuneracion_computable',
        'dias_derecho',
        'dias_gozados',
        'dias_vendidos',
        'dias_pendientes',
        'monto_vendido',
        'monto_pagado_vacaciones',
        'fecha_inicio_goce',
        'fecha_fin_goce',
        'estado',
        'doble_pago',
        'observaciones',
        'registrado_por',
    ];

    protected $casts = [
        'periodo_inicio' => 'date',
        'periodo_fin' => 'date',
        'fecha_inicio_goce' => 'date',
        'fecha_fin_goce' => 'date',
        'sueldo_base_referencia' => 'decimal:2',
        'remuneracion_computable' => 'decimal:2',
        'dias_derecho' => 'integer',
        'dias_gozados' => 'integer',
        'dias_vendidos' => 'integer',
        'dias_pendientes' => 'integer',
        'monto_vendido' => 'decimal:2',
        'monto_pagado_vacaciones' => 'decimal:2',
        'doble_pago' => 'boolean',
    ];

    // ─── Relaciones ───

    public function empleado()
    {
        return $this->belongsTo(Empleado::class);
    }

    public function registradoPor()
    {
        return $this->belongsTo(\App\Models\User::class, 'registrado_por');
    }

    // ─── Scopes ───

    public function scopePendientes($query)
    {
        return $query->whereIn('estado', ['PENDIENTE', 'PARCIAL']);
    }

    public function scopeVencidas($query)
    {
        return $query->where('estado', 'VENCIDO');
    }

    public function scopeDelEmpleado($query, int $empleadoId)
    {
        return $query->where('empleado_id', $empleadoId)->orderBy('anio_laboral');
    }

    // ─── Helpers ───

    /**
     * Recalcular días pendientes y estado
     */
    public function recalcular(): void
    {
        $this->dias_pendientes = $this->dias_derecho - $this->dias_gozados - $this->dias_vendidos;
        if ($this->dias_pendientes < 0) $this->dias_pendientes = 0;

        if ($this->dias_gozados + $this->dias_vendidos >= $this->dias_derecho) {
            $this->estado = 'GOZADO';
        } elseif ($this->dias_gozados > 0 || $this->dias_vendidos > 0) {
            $this->estado = 'PARCIAL';
        }
    }

    /**
     * Valor de 1 día de vacación = rem_computable / 30
     */
    public function getValorDiaAttribute(): float
    {
        return round($this->remuneracion_computable / 30, 2);
    }

    /**
     * Monto pendiente de vacaciones (lo que se le debe)
     */
    public function getMontoPendienteAttribute(): float
    {
        $factor = $this->doble_pago ? 2 : 1;
        return round($this->dias_pendientes * $this->valor_dia * $factor, 2);
    }

    // ─── Boot ───

    protected static function boot()
    {
        parent::boot();

        static::saving(function ($model) {
            $model->dias_pendientes = $model->dias_derecho - $model->dias_gozados - $model->dias_vendidos;
            if ($model->dias_pendientes < 0) $model->dias_pendientes = 0;
        });
    }
}
