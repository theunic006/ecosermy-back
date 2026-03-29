<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Turno extends Model
{
    protected $fillable = [
        'nombre', 'dias_trabajo', 'dias_descanso',
        'horas_jornada', 'descripcion', 'activo'
    ];

    protected $casts = [
        'dias_trabajo' => 'integer',
        'dias_descanso' => 'integer',
        'horas_jornada' => 'decimal:2',
        'activo' => 'boolean',
    ];

    public function empleados()
    {
        return $this->hasMany(Empleado::class);
    }

    public function scopeActivos($query)
    {
        return $query->where('activo', true);
    }

    /**
     * Nombre formateado del turno (ej: 10x5)
     */
    public function getNombreFormatoAttribute(): string
    {
        return $this->dias_trabajo . 'x' . $this->dias_descanso;
    }
}
