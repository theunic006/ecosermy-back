<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\RegistraActividad;

class Configuracion extends Model
{
    use RegistraActividad;

    protected static string $logModulo = 'configuracion';
    protected $table = 'configuraciones';

    protected $fillable = ['clave', 'valor', 'descripcion', 'tipo'];

    /**
     * Cache estático en memoria para evitar queries repetidas en el mismo request
     */
    protected static array $cache = [];

    /**
     * Obtener valor de configuración (con cache en memoria)
     */
    public static function obtener(string $clave, $default = null)
    {
        // Retornar del cache si ya se consultó en este request
        if (array_key_exists($clave, static::$cache)) {
            return static::$cache[$clave] ?? $default;
        }

        $config = self::where('clave', $clave)->first();
        if (!$config) {
            static::$cache[$clave] = null;
            return $default;
        }

        $valor = match ($config->tipo) {
            'number' => (float) $config->valor,
            'boolean' => filter_var($config->valor, FILTER_VALIDATE_BOOLEAN),
            'json' => json_decode($config->valor, true),
            default => $config->valor,
        };

        static::$cache[$clave] = $valor;
        return $valor;
    }

    /**
     * Pre-cargar TODAS las configuraciones en cache (1 sola query)
     * Usar antes de loops que llamen obtener() muchas veces
     */
    public static function precargar(): void
    {
        $configs = self::all();
        foreach ($configs as $config) {
            static::$cache[$config->clave] = match ($config->tipo) {
                'number' => (float) $config->valor,
                'boolean' => filter_var($config->valor, FILTER_VALIDATE_BOOLEAN),
                'json' => json_decode($config->valor, true),
                default => $config->valor,
            };
        }
    }

    /**
     * Limpiar cache estático
     */
    public static function limpiarCache(): void
    {
        static::$cache = [];
    }

    /**
     * Establecer valor de configuración
     */
    public static function establecer(string $clave, $valor, string $descripcion = null, string $tipo = 'string'): void
    {
        if (is_array($valor)) {
            $valor = json_encode($valor);
            $tipo = 'json';
        }

        self::updateOrCreate(
            ['clave' => $clave],
            [
                'valor' => (string) $valor,
                'descripcion' => $descripcion,
                'tipo' => $tipo,
            ]
        );
    }
}
