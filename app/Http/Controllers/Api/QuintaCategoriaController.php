<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\QuintaCategoriaConfig;
use App\Models\QuintaCategoriaTremo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuintaCategoriaController extends Controller
{
    /**
     * Listar configuraciones de UIT por año
     */
    public function index(): JsonResponse
    {
        $configs = QuintaCategoriaConfig::with('tramos')
            ->orderBy('anio', 'desc')
            ->get();

        return response()->json($configs);
    }

    /**
     * Obtener configuración de un año específico
     */
    public function show(int $anio): JsonResponse
    {
        $config = QuintaCategoriaConfig::with('tramos')
            ->where('anio', $anio)
            ->first();

        if (!$config) {
            return response()->json(['message' => 'No hay configuración para el año ' . $anio], 404);
        }

        return response()->json($config);
    }

    /**
     * Crear o actualizar configuración de UIT y tramos
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'anio' => 'required|integer|min:2020',
            'uit' => 'required|numeric|min:0',
            'base_legal' => 'nullable|string|max:100',
            'tramos' => 'required|array|min:1',
            'tramos.*.desde_uit' => 'required|numeric|min:0',
            'tramos.*.hasta_uit' => 'nullable|numeric|min:0',
            'tramos.*.tasa' => 'required|numeric|min:0|max:100',
            'tramos.*.orden' => 'required|integer|min:1',
        ]);

        $config = QuintaCategoriaConfig::updateOrCreate(
            ['anio' => $request->anio],
            ['uit' => $request->uit, 'base_legal' => $request->base_legal]
        );

        // Reemplazar tramos
        QuintaCategoriaTremo::where('config_id', $config->id)->delete();
        foreach ($request->tramos as $tramo) {
            QuintaCategoriaTremo::create(array_merge($tramo, ['config_id' => $config->id]));
        }

        return response()->json([
            'message' => 'Configuración guardada correctamente',
            'config' => $config->load('tramos'),
        ]);
    }

    // ==================== CRUD UIT ====================

    /**
     * Listar todos los valores de UIT
     */
    public function indexUit(): JsonResponse
    {
        $uits = QuintaCategoriaConfig::orderBy('anio', 'desc')->get();
        return response()->json($uits);
    }

    /**
     * Crear nuevo valor de UIT
     */
    public function storeUit(Request $request): JsonResponse
    {
        $request->validate([
            'anio' => 'required|integer|min:2000|unique:quinta_categoria_config,anio',
            'uit' => 'required|numeric|min:0',
            'base_legal' => 'nullable|string|max:100',
        ]);

        $config = QuintaCategoriaConfig::create([
            'anio' => $request->anio,
            'uit' => $request->uit,
            'base_legal' => $request->base_legal,
        ]);

        // Crear tramos por defecto
        $tramos = [
            ['desde_uit' => 0,  'hasta_uit' => 5,    'tasa' => 8,  'orden' => 1],
            ['desde_uit' => 5,  'hasta_uit' => 20,   'tasa' => 14, 'orden' => 2],
            ['desde_uit' => 20, 'hasta_uit' => 35,   'tasa' => 17, 'orden' => 3],
            ['desde_uit' => 35, 'hasta_uit' => 45,   'tasa' => 20, 'orden' => 4],
            ['desde_uit' => 45, 'hasta_uit' => null,  'tasa' => 30, 'orden' => 5],
        ];
        foreach ($tramos as $tramo) {
            QuintaCategoriaTremo::create(array_merge($tramo, ['config_id' => $config->id]));
        }

        return response()->json($config, 201);
    }

    /**
     * Actualizar valor de UIT
     */
    public function updateUit(Request $request, int $id): JsonResponse
    {
        $config = QuintaCategoriaConfig::findOrFail($id);

        $request->validate([
            'anio' => 'required|integer|min:2000|unique:quinta_categoria_config,anio,' . $id,
            'uit' => 'required|numeric|min:0',
            'base_legal' => 'nullable|string|max:100',
        ]);

        $config->update([
            'anio' => $request->anio,
            'uit' => $request->uit,
            'base_legal' => $request->base_legal,
        ]);

        return response()->json($config);
    }

    /**
     * Eliminar valor de UIT
     */
    public function destroyUit(int $id): JsonResponse
    {
        $config = QuintaCategoriaConfig::findOrFail($id);
        $config->delete();

        return response()->json(['message' => 'Registro eliminado correctamente']);
    }

    /**
     * Simulador de 5ta Categoría
     * Recibe sueldo, asig. familiar, bono regular, mes, año
     * Devuelve desglose completo del cálculo
     */
    public function simular(Request $request): JsonResponse
    {
        $request->validate([
            'sueldo_base' => 'required|numeric|min:0',
            'asig_familiar' => 'nullable|numeric|min:0',
            'bono_regular' => 'nullable|numeric|min:0',
            'mes' => 'required|integer|between:1,12',
            'anio' => 'required|integer|min:2020',
            'meses_trabajados' => 'nullable|integer|between:1,12',
            'uit_custom' => 'nullable|numeric|min:0',
        ]);

        $sueldoBase = (float) $request->sueldo_base;
        $asigFamiliar = (float) ($request->asig_familiar ?? 0);
        $bonoRegular = (float) ($request->bono_regular ?? 0);
        $mes = (int) $request->mes;
        $anio = (int) $request->anio;
        $mesesTrabajados = (int) ($request->meses_trabajados ?? $mes); // meses ya trabajados en el año

        // 1. Obtener configuración
        $config = QuintaCategoriaConfig::delAnio($anio);
        if (!$config) {
            return response()->json([
                'message' => 'No hay configuración de UIT para el año ' . $anio,
                'retencion_mensual' => 0,
            ], 404);
        }

        // Si viene uit_custom, usar ese valor; sino usar el de la BD
        $uit = $request->uit_custom ? (float) $request->uit_custom : (float) $config->uit;
        $tramos = $config->tramos;

        // 2. Remuneración mensual
        $remMensual = $sueldoBase + $asigFamiliar + $bonoRegular;

        // 3. Rem. Bruta Acumulada (meses anteriores)
        $remBrutaAcumulada = $remMensual * ($mesesTrabajados - 1);

        // 4. Meses restantes (incluyendo el actual)
        $mesesRestantes = 12 - $mes + 1;

        // 5. Gratificaciones proyectadas (julio y diciembre)
        $remComputableGrat = $sueldoBase + $asigFamiliar + $bonoRegular;
        $gratJulio = ($mes <= 7) ? $remComputableGrat : 0;
        $gratDiciembre = $remComputableGrat; // Siempre se proyecta dic
        $totalGratificaciones = $gratJulio + $gratDiciembre;

        // 6. Renta Anual Proyectada
        $rentaAnualProyectada = $remBrutaAcumulada + ($remMensual * $mesesRestantes) + $totalGratificaciones;

        // 7. Deducción de 7 UITs
        $deduccion7UIT = 7 * $uit;

        // 8. Renta Neta
        $rentaNeta = $rentaAnualProyectada - $deduccion7UIT;

        // 9. Impuesto progresivo por tramos
        $detalleTramos = [];
        $impuestoAnual = 0;
        $rentaRestante = max(0, $rentaNeta);

        foreach ($tramos as $tramo) {
            $desde = (float)$tramo->desde_uit * $uit;
            $hasta = $tramo->hasta_uit !== null ? (float)$tramo->hasta_uit * $uit : PHP_FLOAT_MAX;
            $tasa = (float)$tramo->tasa / 100;
            $rangoTramo = $hasta - $desde;

            if ($rentaRestante <= 0) {
                $detalleTramos[] = [
                    'tramo' => $tramo->orden,
                    'desde_uit' => (float)$tramo->desde_uit,
                    'hasta_uit' => $tramo->hasta_uit,
                    'tasa' => (float)$tramo->tasa,
                    'desde_soles' => round($desde, 2),
                    'hasta_soles' => $tramo->hasta_uit !== null ? round($hasta, 2) : null,
                    'monto_afecto' => 0,
                    'impuesto' => 0,
                ];
                continue;
            }

            $montoAfecto = min($rentaRestante, $rangoTramo);
            $impuestoTramo = round($montoAfecto * $tasa, 2);
            $impuestoAnual += $impuestoTramo;
            $rentaRestante -= $montoAfecto;

            $detalleTramos[] = [
                'tramo' => $tramo->orden,
                'desde_uit' => (float)$tramo->desde_uit,
                'hasta_uit' => $tramo->hasta_uit,
                'tasa' => (float)$tramo->tasa,
                'desde_soles' => round($desde, 2),
                'hasta_soles' => $tramo->hasta_uit !== null ? round($hasta, 2) : null,
                'monto_afecto' => round($montoAfecto, 2),
                'impuesto' => $impuestoTramo,
            ];
        }

        // 10. Divisor según mes (Art. 40° Reglamento)
        $divisor = match (true) {
            $mes >= 1 && $mes <= 3  => 12,
            $mes === 4              => 9,
            $mes >= 5 && $mes <= 7  => 8,
            $mes === 8              => 5,
            $mes >= 9 && $mes <= 11 => 4,
            $mes === 12             => 1,
            default                 => 12,
        };

        // 11. Retención mensual
        $retencionMensual = $rentaNeta > 0 ? round($impuestoAnual / $divisor, 2) : 0;

        return response()->json([
            'configuracion' => [
                'anio' => $anio,
                'uit' => $uit,
                'deduccion_7uit' => round($deduccion7UIT, 2),
            ],
            'datos_ingresados' => [
                'sueldo_base' => $sueldoBase,
                'asig_familiar' => $asigFamiliar,
                'bono_regular' => $bonoRegular,
                'rem_mensual' => round($remMensual, 2),
                'mes' => $mes,
                'meses_trabajados' => $mesesTrabajados,
            ],
            'calculo' => [
                'rem_bruta_acumulada' => round($remBrutaAcumulada, 2),
                'rem_bruta_mes_actual' => round($remMensual, 2),
                'meses_restantes' => $mesesRestantes,
                'proyeccion_restante' => round($remMensual * $mesesRestantes, 2),
                'grat_julio' => round($gratJulio, 2),
                'grat_diciembre' => round($gratDiciembre, 2),
                'total_gratificaciones' => round($totalGratificaciones, 2),
                'renta_anual_proyectada' => round($rentaAnualProyectada, 2),
                'deduccion_7uit' => round($deduccion7UIT, 2),
                'renta_neta' => round($rentaNeta, 2),
            ],
            'tramos' => $detalleTramos,
            'resultado' => [
                'impuesto_anual' => round($impuestoAnual, 2),
                'divisor_mes' => $divisor,
                'retencion_mensual' => $retencionMensual,
            ],
        ]);
    }
}
