<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Afp extends Model
{
    protected $fillable = [
        'nombre', 'comision_flujo', 'comision_mixta',
        'prima_seguro', 'aporte_obligatorio', 'activo'
    ];

    protected $casts = [
        'comision_flujo' => 'decimal:4',
        'comision_mixta' => 'decimal:4',
        'prima_seguro' => 'decimal:4',
        'aporte_obligatorio' => 'decimal:4',
        'activo' => 'boolean',
    ];

    public function empleados()
    {
        return $this->hasMany(Empleado::class);
    }

    /**
     * Total de porcentaje de descuento AFP
     */
    public function getTotalDescuentoAttribute(): float
    {
        return $this->aporte_obligatorio + $this->comision_flujo + $this->prima_seguro;
    }
}
