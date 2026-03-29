<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\RegistraActividad;

class Cargo extends Model
{
    use RegistraActividad;

    protected static string $logModulo = 'cargos';
    protected $fillable = ['nombre', 'descripcion', 'activo'];

    protected $casts = [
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
}
