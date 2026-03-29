<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\RegistraActividad;

class Adelanto extends Model
{
    use RegistraActividad;

    protected static string $logModulo = 'adelantos';
    protected $fillable = [
        'empleado_id', 'periodo_id', 'monto_total', 'tasa',
        'monto_con_interes', 'num_cuotas', 'monto_cuota',
        'cuotas_pagadas', 'saldo_pendiente', 'estado',
        'fecha_adelanto', 'descripcion',
    ];

    protected $casts = [
        'fecha_adelanto' => 'date',
        'monto_total' => 'decimal:2',
        'tasa' => 'decimal:2',
        'monto_con_interes' => 'decimal:2',
        'monto_cuota' => 'decimal:2',
        'saldo_pendiente' => 'decimal:2',
        'num_cuotas' => 'integer',
        'cuotas_pagadas' => 'integer',
    ];

    public function empleado()
    {
        return $this->belongsTo(Empleado::class);
    }

    public function periodo()
    {
        return $this->belongsTo(Periodo::class);
    }

    public function pagos()
    {
        return $this->hasMany(AdelantoPago::class);
    }

    /**
     * Recalcular estado y saldo basándose en pagos realizados
     */
    public function recalcular(): void
    {
        $pagados = $this->pagos()->where('estado', 'PAGADO')->count();
        $montoPagado = $this->pagos()->where('estado', 'PAGADO')->sum('monto');

        $this->cuotas_pagadas = $pagados;
        $this->saldo_pendiente = round($this->monto_con_interes - $montoPagado, 2);

        if ($pagados >= $this->num_cuotas || $this->saldo_pendiente <= 0) {
            $this->estado = 'PAGADO';
            $this->saldo_pendiente = 0;
        } elseif ($pagados > 0) {
            $this->estado = 'EN_PAGO';
        } else {
            $this->estado = 'PENDIENTE';
        }

        $this->save();
    }
}
