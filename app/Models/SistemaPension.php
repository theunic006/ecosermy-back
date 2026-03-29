<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SistemaPension extends Model
{
    protected $table = 'sistemas_pensiones';

    protected $fillable = [
        'tipo',
        'nombre',
        'aporte',
        'comision',
        'seguro',
        'activo'
    ];

    protected $casts = [
        'aporte' => 'decimal:2',
        'comision' => 'decimal:2',
        'seguro' => 'decimal:2',
        'activo' => 'boolean',
    ];

    public function scopeActivos($query)
    {
        return $query->where('activo', true);
    }

    public function scopeTipo($query, $tipo)
    {
        return $query->where('tipo', $tipo);
    }
}
