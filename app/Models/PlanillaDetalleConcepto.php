<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlanillaDetalleConcepto extends Model
{
    protected $fillable = [
        'planilla_detalle_id', 'concepto_id',
        'tipo', 'monto', 'descripcion',
    ];

    protected $casts = [
        'monto' => 'decimal:2',
    ];

    public function planillaDetalle()
    {
        return $this->belongsTo(PlanillaDetalle::class);
    }

    public function concepto()
    {
        return $this->belongsTo(Concepto::class);
    }
}
