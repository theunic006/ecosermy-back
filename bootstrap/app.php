<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Middleware optimizado de CORS antes de todo
        $middleware->prependToGroup('api', \App\Http\Middleware\OptimizedCors::class);
        
        // Log de errores API (captura 5xx, 422)
        $middleware->appendToGroup('api', \App\Http\Middleware\LogApiErrors::class);
        
        // NO usar statefulApi() - causa problemas de CSRF con Bearer tokens
        // Las rutas API usan Bearer tokens, no cookies de sesión
        
        $middleware->alias([
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Capturar excepciones no manejadas en logs de actividad
        $exceptions->reportable(function (\Throwable $e) {
            try {
                if (request()?->is('api/*')) {
                    \App\Models\ActividadLog::registrarError(
                        'sistema',
                        substr("Excepción: " . $e->getMessage(), 0, 500),
                        $e
                    );
                }
            } catch (\Throwable $ignore) {}
        });
    })->create();
