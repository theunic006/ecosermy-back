<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LiquidacionDetalle extends Model
{
    protected $table = 'liquidacion_detalles';

    protected $fillable = [
        'liquidacion_id', 'concepto', 'tipo', 'monto',
        'periodo_desde', 'periodo_hasta', 'dias', 'base_calculo', 'formula_aplicada',
    ];

    protected $casts = [
        'monto' => 'decimal:2',
        'dias' => 'decimal:2',
        'base_calculo' => 'decimal:2',
        'periodo_desde' => 'date',
        'periodo_hasta' => 'date',
    ];

    public function liquidacion() { return $this->belongsTo(Liquidacion::class); }
}
