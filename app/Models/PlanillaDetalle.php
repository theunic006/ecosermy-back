<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlanillaDetalle extends Model
{
    protected $fillable = [
        'planilla_id', 'empleado_id',
        'cargo_nombre', 'area_nombre', 'sueldo_base', 'sistema_pensiones',
        'dias_trabajados', 'dias_libres', 'libres_trabajados',
        'd_extra', 'dias_no_trab', 'd_reducidos',
        'faltas', 'permisos', 'suspensiones', 'descansos_medicos',
        'vacaciones', 'accidentes', 'parada_planta', 'total_horas',
        'remuneracion_basica', 'asignacion_familiar', 'bonos', 'bono_regular',
        'viaticos', 'alimentacion', 'adelanto_recibido',
        'monto_libres_trabajados', 'monto_vacaciones', 'dias_vac_cobradas', 'monto_vac_cobradas', 'monto_horas_extra', 'subsidios',
        'otros_ingresos', 'total_ingresos', 'remuneracion_computable',
        'descuento_onp', 'descuento_afp_aporte', 'descuento_afp_comision',
        'descuento_afp_seguro', 'descuento_afp_total', 'quinta_categoria',
        'descuento_faltas', 'descuento_permisos', 'descuento_suspensiones',
        'adelantos', 'prestamos', 'judicial', 'otros_descuentos',
        'total_descuentos', 'neto_pagar', 'monto_neto_depositar',
        'essalud', 'sctr_salud', 'sctr_pension', 'total_aportes',
        'observaciones',
    ];

    protected $casts = [
        'sueldo_base' => 'decimal:2',
        'dias_trabajados' => 'decimal:1',
        'd_extra' => 'decimal:1',
        'dias_no_trab' => 'decimal:1',
        'd_reducidos' => 'decimal:1',
        'dias_libres' => 'integer',
        'libres_trabajados' => 'integer',
        'faltas' => 'integer',
        'permisos' => 'integer',
        'suspensiones' => 'integer',
        'descansos_medicos' => 'integer',
        'vacaciones' => 'integer',
        'accidentes' => 'integer',
        'parada_planta' => 'integer',
        'total_horas' => 'decimal:2',
        'remuneracion_basica' => 'decimal:2',
        'asignacion_familiar' => 'decimal:2',
        'bonos' => 'decimal:2',
        'bono_regular' => 'decimal:2',
        'viaticos' => 'decimal:2',
        'alimentacion' => 'decimal:2',
        'adelanto_recibido' => 'decimal:2',
        'monto_libres_trabajados' => 'decimal:2',
        'monto_vacaciones' => 'decimal:2',
        'dias_vac_cobradas' => 'integer',
        'monto_vac_cobradas' => 'decimal:2',
        'monto_horas_extra' => 'decimal:2',
        'subsidios' => 'decimal:2',
        'otros_ingresos' => 'decimal:2',
        'total_ingresos' => 'decimal:2',
        'remuneracion_computable' => 'decimal:2',
        'descuento_onp' => 'decimal:2',
        'descuento_afp_aporte' => 'decimal:2',
        'descuento_afp_comision' => 'decimal:2',
        'descuento_afp_seguro' => 'decimal:2',
        'descuento_afp_total' => 'decimal:2',
        'quinta_categoria' => 'decimal:2',
        'descuento_faltas' => 'decimal:2',
        'descuento_permisos' => 'decimal:2',
        'descuento_suspensiones' => 'decimal:2',
        'adelantos' => 'decimal:2',
        'prestamos' => 'decimal:2',
        'judicial' => 'decimal:2',
        'otros_descuentos' => 'decimal:2',
        'total_descuentos' => 'decimal:2',
        'neto_pagar' => 'decimal:2',
        'monto_neto_depositar' => 'decimal:2',
        'essalud' => 'decimal:2',
        'sctr_salud' => 'decimal:2',
        'sctr_pension' => 'decimal:2',
        'total_aportes' => 'decimal:2',
    ];

    public function planilla()
    {
        return $this->belongsTo(Planilla::class);
    }

    public function empleado()
    {
        return $this->belongsTo(Empleado::class);
    }

    public function conceptos()
    {
        return $this->hasMany(PlanillaDetalleConcepto::class);
    }
}
