<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DocumentoEmpleado;
use App\Models\Empleado;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EmpleadoDocumentoController extends Controller
{
    /** Tipos permitidos */
    private const TIPOS = ['asignacion_familiar', 'dni', 'cv', 'contrato', 'otros'];

    /**
     * Listar documentos de un empleado.
     * GET /empleados/{empleadoId}/documentos
     */
    public function index(int $empleadoId): JsonResponse
    {
        $documentos = DocumentoEmpleado::where('empleado_id', $empleadoId)
            ->with('subidoPor:id,name')
            ->orderBy('tipo')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(fn($d) => [
                'id'               => $d->id,
                'tipo'             => $d->tipo,
                'tipo_label'       => $d->tipo_label,
                'nombre'           => $d->nombre,
                'nombre_original'  => $d->nombre_original,
                'tamano'           => $d->tamano,
                'tamano_formateado'=> $d->tamano_formateado,
                'subido_por'       => $d->subidoPor?->name,
                'created_at'       => $d->created_at->format('d/m/Y H:i'),
            ]);

        return response()->json($documentos);
    }

    /**
     * Subir un documento PDF.
     * POST /empleados/{empleadoId}/documentos
     */
    public function store(Request $request, int $empleadoId): JsonResponse
    {
        $request->validate([
            'tipo'   => ['required', 'in:' . implode(',', self::TIPOS)],
            'nombre' => ['required', 'string', 'max:200'],
            'archivo'=> ['required', 'file', 'mimes:pdf', 'max:10240'], // máx 10 MB
        ]);

        $empleado = Empleado::findOrFail($empleadoId);

        // Determinar subcarpeta por unidad (normalizada: minúsculas, espacios → guión bajo)
        $unidad = $empleado->unidad
            ? Str::slug($empleado->unidad, '_')
            : 'sin_unidad';

        $dni  = $empleado->dni ?? 'sin_dni';
        $tipo = $request->tipo;

        // Contar cuántos archivos del mismo tipo ya existen para numerar
        $existentes = DocumentoEmpleado::where('empleado_id', $empleadoId)
            ->where('tipo', $tipo)
            ->count();
        $sufijo = $existentes > 0 ? '_' . ($existentes + 1) : '';

        // Ruta: unidad/dni/tipo_sufijo.pdf
        $carpeta  = "{$unidad}/{$dni}";
        $nombreArchivo = "{$tipo}{$sufijo}.pdf";
        $rutaRelativa  = "{$carpeta}/{$nombreArchivo}";

        // Guardar en disco 'documentos'
        Storage::disk('documentos')->putFileAs($carpeta, $request->file('archivo'), $nombreArchivo);

        $documento = DocumentoEmpleado::create([
            'empleado_id'    => $empleadoId,
            'tipo'           => $tipo,
            'nombre'         => $request->nombre,
            'ruta'           => $rutaRelativa,
            'nombre_original'=> $request->file('archivo')->getClientOriginalName(),
            'tamano'         => $request->file('archivo')->getSize(),
            'subido_por'     => $request->user()->id,
        ]);

        return response()->json([
            'message'    => 'Documento subido correctamente',
            'documento'  => [
                'id'               => $documento->id,
                'tipo'             => $documento->tipo,
                'tipo_label'       => $documento->tipo_label,
                'nombre'           => $documento->nombre,
                'nombre_original'  => $documento->nombre_original,
                'tamano_formateado'=> $documento->tamano_formateado,
                'created_at'       => $documento->created_at->format('d/m/Y H:i'),
            ],
        ], 201);
    }

    /**
     * Descargar / visualizar un documento.
     * GET /empleados/documentos/{id}/descargar
     */
    public function descargar(int $id): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $documento = DocumentoEmpleado::findOrFail($id);

        if (!Storage::disk('documentos')->exists($documento->ruta)) {
            abort(404, 'Archivo no encontrado en el servidor');
        }

        return Storage::disk('documentos')->download(
            $documento->ruta,
            $documento->nombre_original,
            ['Content-Type' => 'application/pdf']
        );
    }

    /**
     * Eliminar un documento.
     * DELETE /empleados/documentos/{id}
     */
    public function destroy(int $id): JsonResponse
    {
        $documento = DocumentoEmpleado::findOrFail($id);

        // Eliminar archivo físico
        if (Storage::disk('documentos')->exists($documento->ruta)) {
            Storage::disk('documentos')->delete($documento->ruta);
        }

        $documento->delete();

        return response()->json(['message' => 'Documento eliminado correctamente']);
    }
}
