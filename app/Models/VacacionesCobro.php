<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\RegistraActividad;

class VacacionesCobro extends Model
{
    use RegistraActividad;

    protected static string $logModulo = 'vacaciones_cobro';
    protected $table = 'vacaciones_cobro';

    protected $fillable = [
        'empleado_id',
        'periodo_id',
        'anio_periodo',
        'fecha_inicio',
        'fecha_fin',
        'fecha_cobro',
        'detalle',
        'dias',
    ];

    protected $casts = [
        'anio_periodo' => 'integer',
        'fecha_inicio' => 'date',
        'fecha_fin' => 'date',
        'fecha_cobro' => 'date',
        'detalle' => 'string',
        'dias' => 'integer',
    ];

    // ─── Relaciones ───

    public function empleado()
    {
        return $this->belongsTo(Empleado::class);
    }

    public function periodo()
    {
        return $this->belongsTo(Periodo::class);
    }

    // ─── Scopes ───

    public function scopeDelEmpleado($query, int $empleadoId)
    {
        return $query->where('empleado_id', $empleadoId);
    }

    public function scopeDelPeriodo($query, int $periodoId)
    {
        return $query->where('periodo_id', $periodoId);
    }
}
