<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AsistenciaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'empleado_id' => 'required|exists:empleados,id',
            'mes' => 'required|integer|between:1,12',
            'anio' => 'required|integer|min:2020',
            'dia' => 'required|integer|between:1,31',
            'tipo_registro' => 'required|string|in:TD,TN,N,0.5,DL,LS,DM,V,LFA,LP,LM,LF,LT,TF,P,R,F,SU',
            'observacion' => 'nullable|string|max:255',
            'bono' => 'nullable|numeric|min:0|max:9999.99',
            'viaticos' => 'nullable|numeric|min:0|max:9999.99',
            'alimentacion' => 'nullable|numeric|min:0|max:9999.99',
        ];
    }

    public function messages(): array
    {
        return [
            'tipo_registro.in' => 'El tipo de registro no es válido.',
            'dia.between' => 'El día debe estar entre 1 y 31.',
        ];
    }
}
