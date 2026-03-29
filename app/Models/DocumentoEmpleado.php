<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentoEmpleado extends Model
{
    protected $table = 'empleado_documentos';

    protected $fillable = [
        'empleado_id',
        'tipo',
        'nombre',
        'ruta',
        'nombre_original',
        'tamano',
        'subido_por',
    ];

    protected $casts = [
        'tamano' => 'integer',
    ];

    // Etiquetas legibles para cada tipo
    public static array $tipos = [
        'asignacion_familiar' => 'Asignación Familiar',
        'dni'                 => 'DNI',
        'cv'                  => 'Currículum Vitae',
        'contrato'            => 'Contrato',
        'otros'               => 'Otros',
    ];

    public function empleado()
    {
        return $this->belongsTo(Empleado::class);
    }

    public function subidoPor()
    {
        return $this->belongsTo(\App\Models\User::class, 'subido_por');
    }

    /** Etiqueta legible del tipo */
    public function getTipoLabelAttribute(): string
    {
        return self::$tipos[$this->tipo] ?? ucfirst($this->tipo);
    }

    /** Tamaño formateado (KB / MB) */
    public function getTamanoFormateadoAttribute(): string
    {
        if (!$this->tamano) return '';
        if ($this->tamano >= 1048576) return round($this->tamano / 1048576, 1) . ' MB';
        return round($this->tamano / 1024, 1) . ' KB';
    }
}
