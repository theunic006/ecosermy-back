<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmpleadoCambio extends Model
{
    protected $table = 'empleado_cambios';

    protected $fillable = [
        'empleado_id',
        'campo',
        'campo_label',
        'valor_anterior',
        'valor_nuevo',
        'modificado_por',
    ];

    // ===== Relaciones =====

    public function empleado()
    {
        return $this->belongsTo(Empleado::class);
    }

    public function modificador()
    {
        return $this->belongsTo(User::class, 'modificado_por');
    }
}
