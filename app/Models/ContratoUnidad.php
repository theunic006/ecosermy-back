<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\RegistraActividad;

class ContratoUnidad extends Model
{
    use RegistraActividad;

    protected static string $logModulo = 'contratos_unidad';

    protected $table = 'contratos_unidad';

    protected $fillable = [
        'unidad',
        'descripcion',
    ];

    public function scopePorUnidad($query, string $unidad)
    {
        return $query->where('unidad', $unidad);
    }
}
