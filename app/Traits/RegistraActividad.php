<?php

namespace App\Traits;

use App\Models\ActividadLog;
use Illuminate\Support\Facades\Log;

/**
 * Trait que auto-registra actividad al crear, actualizar o eliminar un modelo.
 *
 * Uso: `use RegistraActividad;` dentro del modelo.
 *
 * Opcionalmente definir en el modelo:
 *   protected static string $logModulo = 'empleados';
 *   protected static string $logNombreCampo = 'apellidos';  // campo para descripción
 *   protected array $logExcluir = ['updated_at', 'created_at', 'remember_token'];
 */
trait RegistraActividad
{
    public static function bootRegistraActividad(): void
    {
        static::created(function ($model) {
            $model->logActividad('crear', null, $model->getAttributes());
        });

        static::updated(function ($model) {
            $dirty = $model->getDirty();
            if (empty($dirty)) return;

            // Datos originales solo de campos cambiados
            $antes = [];
            foreach (array_keys($dirty) as $key) {
                $antes[$key] = $model->getOriginal($key);
            }
            $model->logActividad('editar', $antes, $dirty);
        });

        static::deleted(function ($model) {
            $model->logActividad('eliminar', $model->getOriginal(), null);
        });
    }

    protected function logActividad(string $accion, ?array $antes, ?array $despues): void
    {
        try {
            $modulo = static::$logModulo ?? $this->inferirModulo();
            $excluir = $this->logExcluir ?? ['updated_at', 'created_at', 'deleted_at', 'remember_token', 'password'];

            // Filtrar campos excluidos
            if ($antes)   $antes   = array_diff_key($antes,   array_flip($excluir));
            if ($despues) $despues = array_diff_key($despues, array_flip($excluir));

            $nombre = $this->obtenerNombreRegistro();
            $descripciones = [
                'crear'    => "Creó {$modulo}: {$nombre}",
                'editar'   => "Editó {$modulo}: {$nombre} (" . implode(', ', array_keys($antes ?? [])) . ")",
                'eliminar' => "Eliminó {$modulo}: {$nombre}",
            ];

            ActividadLog::registrar([
                'modulo'        => $modulo,
                'accion'        => $accion,
                'descripcion'   => $descripciones[$accion] ?? "{$accion} en {$modulo}",
                'datos_antes'   => $antes ?: null,
                'datos_despues' => $despues ?: null,
                'registro_id'   => $this->getKey(),
                'registro_tipo' => static::class,
            ]);
        } catch (\Throwable $e) {
            // Nunca bloquear la operación principal por un fallo de log
            Log::warning("Error al registrar actividad: " . $e->getMessage());
        }
    }

    protected function obtenerNombreRegistro(): string
    {
        // Campo personalizado
        if (isset(static::$logNombreCampo)) {
            return (string) ($this->{static::$logNombreCampo} ?? "#{$this->getKey()}");
        }

        // Intentar campos comunes
        foreach (['nombre', 'name', 'apellidos', 'titulo', 'codigo_trabajador'] as $campo) {
            if (!empty($this->{$campo})) {
                return (string) $this->{$campo};
            }
        }

        return "#{$this->getKey()}";
    }

    protected function inferirModulo(): string
    {
        $class = class_basename(static::class);
        // EmpleadoExtra → empleado_extras → empleado extras
        return strtolower(str_replace('_', ' ', \Illuminate\Support\Str::snake($class)));
    }
}
