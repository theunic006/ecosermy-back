<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmpleadoCeseHistorial extends Model
{
    protected $table = 'empleado_cese_historial';

    protected $fillable = [
        'empleado_id',
        'accion',
        'fecha_cese',
        'motivo_cese',
        'fecha_reactivacion',
        'motivo_reactivacion',
        'situacion_anterior',
        'situacion_nueva',
        'registrado_por',
    ];

    protected $casts = [
        'fecha_cese' => 'date',
        'fecha_reactivacion' => 'date',
    ];

    // ===== Relaciones =====

    public function empleado()
    {
        return $this->belongsTo(Empleado::class);
    }

    public function registradoPor()
    {
        return $this->belongsTo(\App\Models\User::class, 'registrado_por');
    }

    // ===== Scopes =====

    public function scopeCeses($query)
    {
        return $query->where('accion', 'CESE');
    }

    public function scopeReactivaciones($query)
    {
        return $query->where('accion', 'REACTIVACION');
    }
}
