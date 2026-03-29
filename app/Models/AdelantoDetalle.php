<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdelantoDetalle extends Model
{
    protected $table = 'adelanto_detalles';

    protected $fillable = [
        'empleado_id',
        'periodo_id',
        'fecha',
        'monto',
        'descripcion',
    ];

    protected $casts = [
        'fecha' => 'date',
        'monto' => 'decimal:2',
    ];

    public function empleado()
    {
        return $this->belongsTo(Empleado::class);
    }

    public function periodo()
    {
        return $this->belongsTo(Periodo::class);
    }
}
