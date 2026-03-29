<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class HistorialLaboralPrevio extends Model
{
    protected $table = 'historial_laboral_previo';

    protected $fillable = [
        'empleado_id',
        'empresa',
        'ruc',
        'cargo',
        'area',
        'fecha_inicio',
        'fecha_fin',
        'anios',
        'meses',
        'dias',
        'ultimo_sueldo_bruto',
        'moneda',
        'motivo_cese',
        'cts_pendiente',
        'vacaciones_pendientes_dias',
        'reconocer_antiguedad',
        'observaciones',
        'registrado_por',
    ];

    protected $casts = [
        'fecha_inicio' => 'date',
        'fecha_fin' => 'date',
        'anios' => 'integer',
        'meses' => 'integer',
        'dias' => 'integer',
        'ultimo_sueldo_bruto' => 'decimal:2',
        'cts_pendiente' => 'decimal:2',
        'vacaciones_pendientes_dias' => 'integer',
        'reconocer_antiguedad' => 'boolean',
    ];

    // ─── Relaciones ───

    public function empleado()
    {
        return $this->belongsTo(Empleado::class);
    }

    public function registradoPor()
    {
        return $this->belongsTo(\App\Models\User::class, 'registrado_por');
    }

    // ─── Helpers ───

    /**
     * Calcular automáticamente años, meses, días a partir de las fechas
     */
    public function calcularTiempo(): void
    {
        if ($this->fecha_inicio && $this->fecha_fin) {
            $inicio = Carbon::parse($this->fecha_inicio);
            $fin = Carbon::parse($this->fecha_fin);
            $diff = $inicio->diff($fin);

            $this->anios = $diff->y;
            $this->meses = $diff->m;
            $this->dias = $diff->d;
        }
    }

    /**
     * Tiempo total en texto legible
     */
    public function getTiempoTextoAttribute(): string
    {
        $partes = [];
        if ($this->anios > 0) $partes[] = "{$this->anios} año(s)";
        if ($this->meses > 0) $partes[] = "{$this->meses} mes(es)";
        if ($this->dias > 0) $partes[] = "{$this->dias} día(s)";
        return implode(', ', $partes) ?: '0 días';
    }

    // ─── Boot ───

    protected static function boot()
    {
        parent::boot();

        static::saving(function ($model) {
            $model->calcularTiempo();
        });
    }
}
