<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Periodo extends Model
{
    protected $fillable = [
        'mes', 'anio', 'estado', 'fecha_cierre',
        'cerrado_por', 'observaciones',
    ];

    protected $casts = [
        'mes' => 'integer',
        'anio' => 'integer',
        'fecha_cierre' => 'date',
    ];

    public function cerradoPor()
    {
        return $this->belongsTo(User::class, 'cerrado_por');
    }

    public function asistencias()
    {
        return $this->hasMany(Asistencia::class);
    }

    public function planilla()
    {
        return $this->hasOne(Planilla::class);
    }

    public function scopeAbiertos($query)
    {
        return $query->where('estado', 'ABIERTO');
    }

    public function estaAbierto(): bool
    {
        return $this->estado === 'ABIERTO';
    }

    /**
     * Obtener o crear período
     */
    public static function obtenerOCrear(int $mes, int $anio): self
    {
        return self::firstOrCreate(
            ['mes' => $mes, 'anio' => $anio],
            ['estado' => 'ABIERTO']
        );
    }

    /**
     * Nombre del período (ej: "Enero 2026")
     */
    public function getNombreAttribute(): string
    {
        $meses = [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo',
            4 => 'Abril', 5 => 'Mayo', 6 => 'Junio',
            7 => 'Julio', 8 => 'Agosto', 9 => 'Septiembre',
            10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
        ];
        return ($meses[$this->mes] ?? '') . ' ' . $this->anio;
    }
}
