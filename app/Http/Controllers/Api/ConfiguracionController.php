<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Configuracion;
use App\Models\Afp;
use App\Models\Asistencia;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConfiguracionController extends Controller
{
    public function index(): JsonResponse
    {
        $config = Configuracion::all()->pluck('valor', 'clave');
        return response()->json($config);
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->all();
        
        // Batch: construir array para upsert en vez de N queries individuales
        $records = [];
        foreach ($data as $clave => $valor) {
            $tipo = 'string';
            if (is_array($valor)) {
                $valor = json_encode($valor);
                $tipo = 'json';
            }
            $records[] = [
                'clave' => $clave,
                'valor' => (string) $valor,
                'tipo' => $tipo,
                'updated_at' => now(),
                'created_at' => now(),
            ];
        }
        
        if (!empty($records)) {
            Configuracion::upsert($records, ['clave'], ['valor', 'tipo', 'updated_at']);
        }
        
        return response()->json(['message' => 'Configuración actualizada.']);
    }

    public function tiposJornada(): JsonResponse
    {
        $tipos = [];
        foreach (Asistencia::JORNADAS as $jornada) {
            $tipos[] = [
                'codigo' => $jornada,
                'label' => Asistencia::LABELS[$jornada],
                'color' => Asistencia::COLORES[$jornada],
                'horas' => Asistencia::horasSegunTipo($jornada),
            ];
        }
        return response()->json($tipos);
    }

    public function tiposIncidencia(): JsonResponse
    {
        $tipos = [];
        foreach (Asistencia::INCIDENCIAS as $incidencia) {
            $tipos[] = [
                'codigo' => $incidencia,
                'label' => Asistencia::LABELS[$incidencia],
                'color' => Asistencia::COLORES[$incidencia],
            ];
        }
        return response()->json($tipos);
    }

    public function afps(): JsonResponse
    {
        $afps = Afp::orderBy('nombre')->get();
        return response()->json($afps);
    }

    public function updateAfp(int $id, Request $request): JsonResponse
    {
        $request->validate([
            'comision_flujo' => 'numeric|min:0',
            'comision_mixta' => 'numeric|min:0',
            'prima_seguro' => 'numeric|min:0',
            'aporte_obligatorio' => 'numeric|min:0',
        ]);

        $afp = Afp::findOrFail($id);
        $afp->update($request->all());
        return response()->json($afp);
    }
}
