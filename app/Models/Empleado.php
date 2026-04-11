<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\DescuentoJudicial;
use App\Traits\RegistraActividad;

class Empleado extends Model
{
    use SoftDeletes, RegistraActividad;

    protected static string $logModulo = 'empleados';
    protected static string $logNombreCampo = 'apellidos';

    protected $fillable = [
        'codigo_trabajador', 'apellidos', 'nombres', 'dni',
        'fecha_nacimiento', 'grado_instruccion', 'sexo', 'estado_civil', 'direccion',
        'pais', 'departamento', 'provincia', 'distrito',
        'celular', 'email',
        'cargo_id', 'area_id', 'unidad', 'contrato_unidad_id', 'turno_id', 'categoria', 'sueldo_base',
        'fecha_ingreso', 'situacion_contractual', 'tipo_contrato',
        'contrato_inicio', 'contrato_fin', 'bono_regular',
        'tiene_asignacion_familiar', 'val_asig_familiar', 'numero_hijos', 'sistema_pension_id',
        'cuspp', 'essalud_vida', 'val_essalud_vida',
        'banco', 'cuenta_bancaria', 'cci',
        'fecha_cese', 'motivo_cese', 'observaciones', 'concepto',
        'teseo', 'estado',
    ];

    protected $casts = [
        'fecha_nacimiento' => 'date',
        'fecha_ingreso' => 'date',
        'contrato_inicio' => 'date',
        'contrato_fin' => 'date',
        'fecha_cese' => 'date',
        'sueldo_base' => 'decimal:2',
        'val_asig_familiar' => 'decimal:2',
        'tiene_asignacion_familiar' => 'boolean',
        'essalud_vida' => 'boolean',
        'bono_regular' => 'decimal:2',
        'val_essalud_vida' => 'decimal:2',
        'teseo' => 'boolean',
    ];

    // ===== Scopes estado activo/inactivo =====
    public function scopeActivos($query)
    {
        return $query->where('estado', 'activo');
    }

    public function scopeInactivos($query)
    {
        return $query->where('estado', 'inactivo');
    }

    protected $appends = ['nombre_completo'];

    // ===== Relaciones =====

    public function cargo()
    {
        return $this->belongsTo(Cargo::class);
    }

    public function area()
    {
        return $this->belongsTo(Area::class);
    }

    public function contratoUnidad()
    {
        return $this->belongsTo(ContratoUnidad::class, 'contrato_unidad_id');
    }

    public function turno()
    {
        return $this->belongsTo(Turno::class);
    }

    public function sistemaPension()
    {
        return $this->belongsTo(SistemaPension::class);
    }

    public function asistencias()
    {
        return $this->hasMany(Asistencia::class);
    }

    public function planillaDetalles()
    {
        return $this->hasMany(PlanillaDetalle::class);
    }

    public function empleadoExtras()
    {
        return $this->hasMany(EmpleadoExtra::class);
    }

    public function horaExtraDetalles()
    {
        return $this->hasMany(HoraExtraDetalle::class);
    }

    public function adelantoDetalles()
    {
        return $this->hasMany(AdelantoDetalle::class);
    }

    public function contratosHistorial()
    {
        return $this->hasMany(ContratoHistorial::class)->orderBy('contrato_numero', 'desc');
    }

    public function descuentosJudiciales()
    {
        return $this->hasMany(DescuentoJudicial::class)->orderBy('activo', 'desc');
    }

    public function amonestaciones()
    {
        return $this->hasMany(Amonestacion::class)->orderBy('fecha', 'desc');
    }

    public function historialLaboralPrevio()
    {
        return $this->hasMany(HistorialLaboralPrevio::class)->orderBy('fecha_inicio', 'desc');
    }

    public function vacacionesControl()
    {
        return $this->hasMany(VacacionesControl::class)->orderBy('anio_laboral');
    }

    public function historialCeses()
    {
        return $this->hasMany(EmpleadoCeseHistorial::class)->orderBy('created_at', 'desc');
    }

    // ===== Accessors =====

    public function getNombreCompletoAttribute(): string
    {
        return $this->apellidos . ', ' . $this->nombres;
    }

    // ===== Scopes =====

    public function scopeVigentes($query)
    {
        return $query->where('situacion_contractual', 'VIGENTE');
    }

    public function scopeCesados($query)
    {
        return $query->where('situacion_contractual', 'CESADO');
    }

    public function scopePorArea($query, $area_id)
    {
        return $query->where('area_id', $area_id);
    }

    public function scopeBuscar($query, $termino)
    {
        return $query->where(function ($q) use ($termino) {
            $q->where('apellidos', 'LIKE', "%{$termino}%")
              ->orWhere('nombres', 'LIKE', "%{$termino}%")
              ->orWhere('dni', 'LIKE', "%{$termino}%")
              ->orWhere('codigo_trabajador', 'LIKE', "%{$termino}%");
        });
    }

    /**
     * Generar código de trabajador autoincremental
     */
    public static function generarCodigo(): string
    {
        $ultimo = self::withTrashed()->orderBy('id', 'desc')->first();
        $numero = $ultimo ? intval(substr($ultimo->codigo_trabajador, 3)) + 1 : 1;
        return 'ECO' . str_pad($numero, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Verificar si contrato está próximo a vencer
     */
    public function contratoProximoVencer(int $dias = 30): bool
    {
        if (!$this->contrato_fin) return false;
        return $this->contrato_fin->diffInDays(now()) <= $dias && $this->contrato_fin->isFuture();
    }
}
