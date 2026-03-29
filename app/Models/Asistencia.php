<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Asistencia extends Model
{
    // Nota: El logging de tareo se hace explícitamente en TareoController
    // porque las operaciones masivas (upsert, bulk delete) no disparan model events.

    protected $fillable = [
        'empleado_id', 'periodo_id', 'fecha', 'dia',
        'tipo_registro', 'lt_acumulado', 'horas_trabajadas',
        'observacion', 'registrado_por',
        'bono', 'viaticos', 'alimentacion',
    ];

    protected $casts = [
        'fecha' => 'date',
        'dia' => 'integer',
        'lt_acumulado' => 'boolean',
        'horas_trabajadas' => 'decimal:2',
        'bono' => 'decimal:2',
        'viaticos' => 'decimal:2',
        'alimentacion' => 'decimal:2',
    ];

    // Constantes de tipos de registro
    const JORNADAS = ['JT', 'N'];
    const INCIDENCIAS = ['DL', 'LT', 'DM', 'F', 'P', 'SU', 'AC', 'V', 'LP', 'PP'];

    const LABELS = [
        'JT' => 'Jornada Trabajada',
        'N' => 'Noche',
        'DL' => 'Día Libre',
        'LT' => 'Libre Trabajado',
        'DM' => 'Descanso Médico',
        'F' => 'Falta',
        'P' => 'Permiso',
        'SU' => 'Suspensión',
        'AC' => 'Accidente',
        'V' => 'Vacaciones',
        'LP' => 'Licencia Paternidad',
        'PP' => 'Parada de Planta',
    ];

    const COLORES = [
        'JT' => '#4caf50',
        'N' => '#7b1fa2',
        'DL' => '#90caf9',
        'LT' => '#ff9800',
        'DM' => '#f44336',
        'F' => '#d32f2f',
        'P' => '#ffc107',
        'SU' => '#795548',
        'AC' => '#e91e63',
        'V' => '#00bcd4',
        'LP' => '#009688',
        'PP' => '#607d8b',
    ];

    // Relaciones
    public function empleado()
    {
        return $this->belongsTo(Empleado::class);
    }

    public function periodo()
    {
        return $this->belongsTo(Periodo::class);
    }

    public function registradoPor()
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }

    // Scopes
    public function scopeDelMes($query, int $mes, int $anio)
    {
        return $query->whereHas('periodo', function ($q) use ($mes, $anio) {
            $q->where('mes', $mes)->where('anio', $anio);
        });
    }

    public function scopeDelEmpleado($query, int $empleado_id)
    {
        return $query->where('empleado_id', $empleado_id);
    }

    /**
     * Determinar si es un día trabajado
     */
    public function esDiaTrabajado(): bool
    {
        return in_array($this->tipo_registro, self::JORNADAS) ||
               $this->tipo_registro === 'LT';
    }

    /**
     * Obtener las horas según tipo de jornada
     * Para TD/TN (Trabajo Día/Noche), se determina por el turno del empleado
     */
    public static function horasSegunTipo(string $tipo, ?Empleado $empleado = null): float
    {
        // Para trabajo de día o noche, usar las horas del turno del empleado
        if (in_array($tipo, ['TD', 'TN']) && $empleado && $empleado->turno) {
            return $empleado->turno->horas ?? 8.00;
        }

        return match($tipo) {
            'TD' => 8.00,  // Trabajo de día (por defecto)
            'TN' => 8.00,  // Trabajo de noche
            'LT' => 8.00,  // Libre trabajado
            'TF' => 8.00,  // Trabajo feriado
            'TFD' => 8.00, // Trabajo feriado en día libre
            default => 0,  // DL, DM, F, P, SU, V, LP, LM, R, LF = 0 horas
        };
    }
}
