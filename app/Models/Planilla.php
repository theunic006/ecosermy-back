<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\RegistraActividad;

class Planilla extends Model
{
    use RegistraActividad;

    protected static string $logModulo = 'planilla';
    protected $fillable = [
        'periodo_id', 'mes', 'anio', 'estado',
        'total_ingresos', 'total_descuentos', 'total_aportes', 'total_neto',
        'total_trabajadores', 'calculado_por', 'aprobado_por',
        'fecha_calculo', 'fecha_aprobacion', 'observaciones',
    ];

    protected $casts = [
        'mes' => 'integer',
        'anio' => 'integer',
        'total_ingresos' => 'decimal:2',
        'total_descuentos' => 'decimal:2',
        'total_aportes' => 'decimal:2',
        'total_neto' => 'decimal:2',
        'total_trabajadores' => 'integer',
        'fecha_calculo' => 'datetime',
        'fecha_aprobacion' => 'datetime',
    ];

    public function periodo()
    {
        return $this->belongsTo(Periodo::class);
    }

    public function detalles()
    {
        return $this->hasMany(PlanillaDetalle::class);
    }

    public function calculadoPor()
    {
        return $this->belongsTo(User::class, 'calculado_por');
    }

    public function aprobadoPor()
    {
        return $this->belongsTo(User::class, 'aprobado_por');
    }

    public function scopeDelMes($query, int $mes, int $anio)
    {
        return $query->where('mes', $mes)->where('anio', $anio);
    }
}
