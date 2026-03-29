<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmpleadoExtra extends Model
{
    protected $fillable = [
        'empleado_id',
        'periodo_id',
        'bono',
        'detalle_bono',
        'viaticos',
        'detalle_movilidad',
        'alimentacion',
        'detalle_alimentacion',
        'hora_extra_inicio',
        'hora_extra_fin',
        'hora_extra_total',
        'td', 'tn', 'n', 'medio_dia', 'dl', 'ls', 'lt', 'dm', 'f', 'p', 'su', 'v', 'lfa', 'lp', 'lm', 'r', 'lsg', 'tf', 'tfd', 'lf',
        'dias',
        'redondeo',
        'd_extra',
        'dias_no_trab',
        'd_reducidos',
        'total_dias',
        'rem_bruta',
        'otros_descuentos',
        'descripcion_otros_descuentos',
    ];

    protected $casts = [
        'bono' => 'decimal:2',
        'detalle_bono' => 'string',
        'viaticos' => 'decimal:2',
        'detalle_movilidad' => 'string',
        'alimentacion' => 'decimal:2',
        'detalle_alimentacion' => 'string',
        'hora_extra_total' => 'decimal:2',
        'td' => 'integer',
        'tn' => 'integer',
        'n' => 'integer',
        'medio_dia' => 'integer',
        'dl' => 'integer',
        'ls' => 'integer',
        'lt' => 'integer',
        'dm' => 'integer',
        'f' => 'integer',
        'p' => 'integer',
        'su' => 'integer',
        'v' => 'integer',
        'lfa' => 'integer',
        'lp' => 'integer',
        'lm' => 'integer',
        'r' => 'integer',
        'lsg' => 'integer',
        'tf' => 'integer',
        'tfd' => 'integer',
        'lf' => 'integer',
        'dias' => 'integer',
        'redondeo' => 'decimal:2',
        'd_extra' => 'decimal:2',
        'dias_no_trab' => 'decimal:2',
        'd_reducidos' => 'decimal:2',
        'total_dias' => 'decimal:2',
        'rem_bruta' => 'decimal:2',
        'otros_descuentos' => 'decimal:2',
        'descripcion_otros_descuentos' => 'string',
    ];

    public function empleado()
    {
        return $this->belongsTo(Empleado::class);
    }

    public function periodo()
    {
        return $this->belongsTo(Periodo::class);
    }

    public function horasExtraDetalles()
    {
        return $this->hasMany(HoraExtraDetalle::class, 'empleado_id', 'empleado_id')
            ->where('periodo_id', $this->periodo_id);
    }
}
