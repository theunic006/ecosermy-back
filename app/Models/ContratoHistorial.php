<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\RegistraActividad;

class ContratoHistorial extends Model
{
    use RegistraActividad;

    protected static string $logModulo = 'contratos';
    protected $table = 'contratos_historial';

    // ===== Constantes de estado del proceso =====
    const ESTADO_BORRADOR        = 'borrador';
    const ESTADO_PENDIENTE_FIRMA = 'pendiente_firma';
    const ESTADO_FIRMADO         = 'firmado';
    const ESTADO_NO_RENOVADO     = 'no_renovado';

    const ESTADOS_PROCESO = [
        self::ESTADO_BORRADOR,
        self::ESTADO_PENDIENTE_FIRMA,
        self::ESTADO_FIRMADO,
        self::ESTADO_NO_RENOVADO,
    ];

    protected $fillable = [
        'empleado_id',
        'contrato_numero',
        'fecha_inicio',
        'fecha_fin',
        'fecha_cese',
        'tipo_contrato',
        'cargo',
        'area',
        'sueldo',
        'situacion',
        'motivo_cese',
        'observaciones',
        'registrado_por',
        // Nuevos campos del proceso
        'estado_proceso',
        'documento_firmado_ruta',
        'motivo_no_renovacion',
        'decidido_por',
        'fecha_decision',
    ];

    protected $casts = [
        'fecha_inicio'   => 'date',
        'fecha_fin'      => 'date',
        'fecha_cese'     => 'date',
        'fecha_decision' => 'date',
        'sueldo'         => 'decimal:2',
    ];

    // ===== Relaciones =====

    public function empleado()
    {
        return $this->belongsTo(Empleado::class);
    }

    public function registrador()
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }

    public function decisor()
    {
        return $this->belongsTo(User::class, 'decidido_por');
    }

    // ===== Scopes =====

    public function scopeVigentes($query)
    {
        return $query->where('situacion', 'VIGENTE');
    }

    public function scopeCesados($query)
    {
        return $query->where('situacion', 'CESADO');
    }

    // ===== Helpers =====

    /**
     * Obtener el siguiente número de contrato para un empleado
     */
    public static function siguienteNumero(int $empleadoId): int
    {
        $ultimo = self::where('empleado_id', $empleadoId)->max('contrato_numero');
        return ($ultimo ?? 0) + 1;
    }

    /**
     * Etiqueta legible del estado del proceso
     */
    public function getEstadoProcesoLabelAttribute(): string
    {
        return match ($this->estado_proceso) {
            self::ESTADO_BORRADOR        => 'Borrador',
            self::ESTADO_PENDIENTE_FIRMA => 'Pendiente Firma',
            self::ESTADO_FIRMADO         => 'Firmado',
            self::ESTADO_NO_RENOVADO     => 'No Renovado',
            default                      => 'Borrador',
        };
    }
}
