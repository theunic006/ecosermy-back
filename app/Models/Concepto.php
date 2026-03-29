<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Concepto extends Model
{
    protected $fillable = [
        'codigo', 'nombre', 'descripcion', 'tipo',
        'es_remunerativo', 'afecto_renta', 'afecto_essalud',
        'afecto_pensiones', 'es_fijo', 'monto_fijo',
        'porcentaje', 'orden', 'activo',
    ];

    protected $casts = [
        'es_remunerativo' => 'boolean',
        'afecto_renta' => 'boolean',
        'afecto_essalud' => 'boolean',
        'afecto_pensiones' => 'boolean',
        'es_fijo' => 'boolean',
        'monto_fijo' => 'decimal:2',
        'porcentaje' => 'decimal:4',
        'orden' => 'integer',
        'activo' => 'boolean',
    ];

    public function scopeIngresos($query)
    {
        return $query->where('tipo', 'INGRESO');
    }

    public function scopeDescuentos($query)
    {
        return $query->where('tipo', 'DESCUENTO');
    }

    public function scopeAportes($query)
    {
        return $query->where('tipo', 'APORTE_EMPLEADOR');
    }

    public function scopeActivos($query)
    {
        return $query->where('activo', true);
    }
}
