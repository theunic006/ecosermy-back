<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\RegistraActividad;

class DescuentoJudicial extends Model
{
    use RegistraActividad;

    protected static string $logModulo = 'descuentos_judiciales';
    protected $table = 'descuentos_judiciales';

    protected $fillable = [
        'empleado_id',
        'nombre_beneficiario',
        'apellidos_beneficiario',
        'monto',
        'expediente',
        'juzgado',
        'numero_cuenta_beneficiario',
        'banco_beneficiario',
        'concepto',
        'activo',
        'observaciones',
    ];

    protected $casts = [
        'monto'  => 'decimal:2',
        'activo' => 'boolean',
    ];

    // ===== Relaciones =====

    public function empleado()
    {
        return $this->belongsTo(Empleado::class);
    }

    // ===== Accessors =====

    public function getBeneficiarioCompletoAttribute(): string
    {
        return $this->apellidos_beneficiario . ', ' . $this->nombre_beneficiario;
    }
}
