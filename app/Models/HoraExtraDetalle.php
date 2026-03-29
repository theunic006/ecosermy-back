<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HoraExtraDetalle extends Model
{
    protected $table = 'hora_extra_detalles';

    protected $fillable = [
        'empleado_id',
        'periodo_id',
        'fecha',
        'hora_inicio',
        'hora_fin',
        'total_horas',
    ];

    protected $casts = [
        'fecha' => 'date',
        'total_horas' => 'decimal:2',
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
