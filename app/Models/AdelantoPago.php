<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdelantoPago extends Model
{
    protected $fillable = [
        'adelanto_id', 'periodo_id', 'num_cuota',
        'monto', 'estado', 'fecha_pago',
    ];

    protected $casts = [
        'fecha_pago' => 'date',
        'monto' => 'decimal:2',
        'num_cuota' => 'integer',
    ];

    public function adelanto()
    {
        return $this->belongsTo(Adelanto::class);
    }

    public function periodo()
    {
        return $this->belongsTo(Periodo::class);
    }
}
