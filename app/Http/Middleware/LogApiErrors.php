<?php

namespace App\Http\Middleware;

use App\Models\ActividadLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware que captura errores de respuesta (4xx/5xx) y los registra
 * como logs del sistema automáticamente.
 */
class LogApiErrors
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        try {
            $status = $response->getStatusCode();

            // Solo loguear errores del servidor (5xx) y algunos client (422, 403, 404)
            if ($status >= 500) {
                $body = json_decode($response->getContent(), true);
                $mensaje = $body['message'] ?? $body['error'] ?? "Error {$status}";

                ActividadLog::registrar([
                    'tipo'        => 'sistema',
                    'nivel'       => 'error',
                    'modulo'      => $this->inferirModulo($request),
                    'accion'      => 'error_servidor',
                    'descripcion' => substr("Error {$status}: {$mensaje}", 0, 500),
                    'datos_antes' => [
                        'status'  => $status,
                        'message' => substr($mensaje, 0, 1000),
                        'input'   => $this->sanitizeInput($request),
                    ],
                ]);
            } elseif ($status === 422) {
                $body = json_decode($response->getContent(), true);
                $errores = $body['errors'] ?? $body['message'] ?? 'Validación fallida';

                ActividadLog::registrar([
                    'tipo'        => 'sistema',
                    'nivel'       => 'warning',
                    'modulo'      => $this->inferirModulo($request),
                    'accion'      => 'validacion_fallida',
                    'descripcion' => substr("Validación fallida en {$request->method()} {$request->path()}", 0, 500),
                    'datos_antes' => [
                        'errors' => is_array($errores) ? array_slice($errores, 0, 10) : $errores,
                        'input'  => $this->sanitizeInput($request),
                    ],
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning("LogApiErrors middleware error: " . $e->getMessage());
        }

        return $response;
    }

    private function inferirModulo(Request $request): string
    {
        $segments = $request->segments();
        // /api/empleados/5 → empleados
        foreach ($segments as $seg) {
            if ($seg === 'api') continue;
            if (is_numeric($seg)) continue;
            return $seg;
        }
        return 'general';
    }

    private function sanitizeInput(Request $request): array
    {
        $input = $request->except(['password', 'password_confirmation', 'token', '_token']);
        // Truncar valores largos
        return array_map(function ($v) {
            if (is_string($v) && strlen($v) > 500) return substr($v, 0, 500) . '...';
            return $v;
        }, $input);
    }
}
