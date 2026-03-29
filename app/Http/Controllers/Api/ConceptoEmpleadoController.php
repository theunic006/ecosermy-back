<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConceptoEmpleadoController extends Controller
{
    private string $path;

    private array $defaults = [
        'Personal de planta',
        'Personal por proyecto',
        'Personal de confianza',
        'Personal operativo',
        'Personal administrativo',
        'Reemplazo temporal',
        'Destaque',
        'Practicante',
        'Contrato de obra',
        'Contrato de servicio',
        'Personal de apoyo',
        'Personal eventual',
    ];

    public function __construct()
    {
        $this->path = storage_path('app/conceptos_empleado.json');
    }

    private function leerLista(): array
    {
        if (!file_exists($this->path)) {
            return $this->defaults;
        }
        $data = json_decode(file_get_contents($this->path), true);
        return is_array($data) ? $data : $this->defaults;
    }

    private function guardarLista(array $lista): void
    {
        file_put_contents(
            $this->path,
            json_encode($lista, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );
    }

    public function index(): JsonResponse
    {
        return response()->json($this->leerLista());
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'concepto' => 'required|string|max:200',
        ]);

        $nuevo = trim($request->concepto);
        $lista = $this->leerLista();

        $yaExiste = collect($lista)
            ->contains(fn($c) => mb_strtolower($c) === mb_strtolower($nuevo));

        if (!$yaExiste) {
            array_unshift($lista, $nuevo);
            $this->guardarLista($lista);
        }

        return response()->json($lista);
    }

    public function destroy(Request $request): JsonResponse
    {
        $request->validate([
            'concepto' => 'required|string',
        ]);

        $borrar = mb_strtolower(trim($request->concepto));
        $lista  = $this->leerLista();
        $lista  = array_values(
            array_filter($lista, fn($c) => mb_strtolower($c) !== $borrar)
        );
        $this->guardarLista($lista);

        return response()->json($lista);
    }
}
