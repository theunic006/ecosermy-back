<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EmpleadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $empleadoId = $this->route('empleado')?->id ?? $this->route('empleado');
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');

        $rules = [
            'apellidos' => 'required|string|max:100',
            'nombres' => 'required|string|max:100',
            'dni' => 'required|string|size:8|unique:empleados,dni,' . $empleadoId,
            'fecha_nacimiento' => 'nullable|date|before:today',
            'grado_instruccion' => 'nullable|string|max:100',
            'sexo' => 'nullable|in:M,F',
            'estado_civil' => 'nullable|string|max:50',
            'direccion' => 'nullable|string|max:255',
            'pais' => 'nullable|string|max:100',
            'departamento' => 'nullable|string|max:100',
            'provincia' => 'nullable|string|max:100',
            'distrito' => 'nullable|string|max:100',
            'celular' => 'nullable|string|max:15',
            'email' => 'nullable|email|max:100',
            'cargo_id' => 'required|exists:cargos,id',
            'area_id' => 'required|exists:areas,id',
            'unidad' => 'nullable|string|max:100',
            'contrato_unidad_id' => 'nullable|exists:contratos_unidad,id',
            'turno_id' => 'nullable|exists:turnos,id',
            'categoria' => 'nullable|in:OBRERO,EMPLEADO',
            'sueldo_base' => 'required|numeric|min:0',
            'fecha_ingreso' => 'required|date',
            'situacion_contractual' => 'required|in:VIGENTE,CESADO,SUSPENDIDO,NUEVO',
            'tipo_contrato' => 'nullable|string|max:50',
            'contrato_inicio' => 'nullable|date',
            'contrato_fin' => 'nullable|date|after_or_equal:contrato_inicio',
            'bono_regular' => 'nullable|numeric|min:0',
            'tiene_asignacion_familiar' => 'boolean',
            'val_asig_familiar' => 'nullable|numeric|min:0',
            'numero_hijos' => 'nullable|integer|min:0',
            'sistema_pensiones' => ($isUpdate ? 'sometimes|' : 'required|') . 'in:ONP,AFP',
            'afp_id' => 'nullable|exists:afps,id',
            'sistema_pension_id' => 'nullable|exists:sistemas_pensiones,id',
            'cuspp' => 'nullable|string|max:20',
            'essalud_vida' => 'boolean',
            'val_essalud_vida' => 'nullable|numeric|min:0',
            'banco' => 'nullable|string|max:50',
            'cuenta_bancaria' => 'nullable|string|max:30',
            'cci' => 'nullable|string|max:25',
            'fecha_cese' => 'nullable|date',
            'motivo_cese' => 'nullable|string|max:255',
            'observaciones' => 'nullable|string',
            'concepto' => 'nullable|string|max:200',
            'teseo' => 'boolean',
        ];

        return $rules;
    }

    public function messages(): array
    {
        return [
            'dni.size' => 'El DNI debe tener exactamente 8 dígitos.',
            'dni.unique' => 'El DNI ya está registrado.',
            'contrato_fin.after_or_equal' => 'La fecha fin de contrato debe ser posterior a la fecha inicio.',
        ];
    }
}
