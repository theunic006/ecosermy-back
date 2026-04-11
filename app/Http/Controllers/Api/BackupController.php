<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BackupController extends Controller
{
    private string $dir;

    public function __construct()
    {
        $this->dir = storage_path('app/backups');
    }

    // ─── Listar todos los backups ─────────────────────────────────────────────

    public function index(): JsonResponse
    {
        if (!is_dir($this->dir)) {
            return response()->json([
                'backups'      => [],
                'total'        => 0,
                'storage_used' => '0 B',
                'ultimo'       => null,
            ]);
        }

        $archivos = glob($this->dir . '/*.sql') ?: [];

        $backups = collect($archivos)
            ->map(function (string $file) {
                $nombre = basename($file);
                $size   = filesize($file);
                $mtime  = filemtime($file);

                // Determinar tipo: auto | manual
                $tipo = str_ends_with($nombre, '-auto.sql') ? 'Automático' : 'Manual';

                return [
                    'nombre'     => $nombre,
                    'size'       => $size,
                    'size_human' => $this->formatBytes($size),
                    'fecha'      => date('Y-m-d H:i:s', $mtime),
                    'tipo'       => $tipo,
                ];
            })
            ->sortByDesc('fecha')
            ->values();

        $storageTotal = $backups->sum('size');
        $ultimo       = $backups->isNotEmpty() ? $backups->first()['fecha'] : null;

        return response()->json([
            'backups'      => $backups,
            'total'        => $backups->count(),
            'storage_used' => $this->formatBytes($storageTotal),
            'ultimo'       => $ultimo,
        ]);
    }

    // ─── Crear backup manual ──────────────────────────────────────────────────

    public function crear(Request $request): JsonResponse
    {
        if (!is_dir($this->dir)) {
            mkdir($this->dir, 0755, true);
        }

        $fecha    = now()->format('d-m-y_Hi');
        $filename = "backup-{$fecha}-manual.sql";
        $path     = $this->dir . '/' . $filename;

        try {
            $exitCode = Artisan::call('backup:database', ['--label' => 'manual']);

            // El comando crea el archivo con timestamp propio; buscar el manual más reciente
            $manuales = glob($this->dir . '/backup-*-manual.sql') ?: [];
            if (empty($manuales)) {
                return response()->json(['error' => 'No se generó el archivo de backup'], 500);
            }

            // Ordenar por fecha de modificación y tomar el más reciente
            usort($manuales, fn($a, $b) => filemtime($b) - filemtime($a));
            $archivo  = basename($manuales[0]);
            $tamano   = filesize($manuales[0]);

            return response()->json([
                'mensaje'    => 'Backup creado exitosamente',
                'nombre'     => $archivo,
                'size_human' => $this->formatBytes($tamano),
                'fecha'      => date('Y-m-d H:i:s', filemtime($manuales[0])),
                'tipo'       => 'Manual',
            ]);

        } catch (\Throwable $e) {
            Log::error('BackupController::crear error: ' . $e->getMessage());
            return response()->json(['error' => 'Error al crear el backup: ' . $e->getMessage()], 500);
        }
    }

    // ─── Descargar un backup ──────────────────────────────────────────────────

    public function descargar(string $filename): StreamedResponse|JsonResponse
    {
        $filename = basename($filename); // prevenir path traversal
        $path     = $this->dir . '/' . $filename;

        if (!file_exists($path)) {
            return response()->json(['error' => 'Archivo no encontrado'], 404);
        }

        $size = filesize($path);

        return response()->streamDownload(
            function () use ($path) {
                $handle = fopen($path, 'rb');
                while (!feof($handle)) {
                    echo fread($handle, 8192);
                    flush();
                }
                fclose($handle);
            },
            $filename,
            [
                'Content-Type'        => 'application/sql',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
                'Content-Length'      => $size,
            ]
        );
    }

    // ─── Eliminar un backup ───────────────────────────────────────────────────

    public function eliminar(string $filename): JsonResponse
    {
        $filename = basename($filename);
        $path     = $this->dir . '/' . $filename;

        if (!file_exists($path)) {
            return response()->json(['error' => 'Archivo no encontrado'], 404);
        }

        unlink($path);
        Log::info("Backup eliminado manualmente: {$filename}");

        return response()->json(['mensaje' => 'Backup eliminado correctamente']);
    }

    // ─── Helper ───────────────────────────────────────────────────────────────

    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1073741824) return number_format($bytes / 1073741824, 2) . ' GB';
        if ($bytes >= 1048576)   return number_format($bytes / 1048576, 2) . ' MB';
        if ($bytes >= 1024)      return number_format($bytes / 1024, 2) . ' KB';
        return $bytes . ' B';
    }
}
