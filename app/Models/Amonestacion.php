<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Amonestacion extends Model
{
    protected $table = 'amonestaciones';

    protected $fillable = [
        'empleado_id',
        'tipo',
        'motivo',
        'fecha',
    ];

    protected $casts = [
        'fecha' => 'date',
    ];

    public function empleado()
    {
        return $this->belongsTo(Empleado::class);
    }
}
