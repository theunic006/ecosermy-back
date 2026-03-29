<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ActividadLog extends Model
{
    protected $table = 'actividad_logs';

    protected $fillable = [
        'user_id', 'user_nombre', 'tipo', 'nivel',
        'modulo', 'accion', 'descripcion',
        'datos_antes', 'datos_despues',
        'registro_id', 'registro_tipo',
        'ip', 'user_agent', 'dispositivo', 'ubicacion',
        'url', 'metodo',
    ];

    protected $casts = [
        'datos_antes'  => 'array',
        'datos_despues' => 'array',
    ];

    /* ── Relación ── */
    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    /* ── Scopes ── */
    public function scopeDeUsuario($q)
    {
        return $q->where('tipo', 'usuario');
    }

    public function scopeDeSistema($q)
    {
        return $q->where('tipo', 'sistema');
    }

    public function scopeDeModulo($q, string $modulo)
    {
        return $q->where('modulo', $modulo);
    }

    public function scopeDeNivel($q, string $nivel)
    {
        return $q->where('nivel', $nivel);
    }

    /* ── Helper estático para crear logs rápido ── */
    public static function registrar(array $data): self
    {
        $user = auth()->user();
        $request = request();
        $userAgent = $request?->userAgent() ?? '';
        $ip = $request?->ip();

        $log = static::create(array_merge([
            'user_id'      => $user?->id,
            'user_nombre'  => $user ? ($user->name ?? $user->email) : 'Sistema',
            'tipo'         => 'usuario',
            'nivel'        => 'info',
            'ip'           => $ip,
            'user_agent'   => substr($userAgent, 0, 500),
            'dispositivo'  => static::parsearDispositivo($userAgent),
            'ubicacion'    => null, // se resuelve async después
            'url'          => substr($request?->fullUrl() ?? '', 0, 500),
            'metodo'       => $request?->method(),
        ], $data));

        // Resolver geolocalización en background (no bloquea)
        try {
            if ($ip && !in_array($ip, ['127.0.0.1', '::1', '172.24.0.1']) && !str_starts_with($ip, '192.168.') && !str_starts_with($ip, '10.')) {
                $ubicacion = static::obtenerUbicacion($ip);
                if ($ubicacion) {
                    $log->update(['ubicacion' => $ubicacion]);
                }
            } else {
                $log->update(['ubicacion' => 'Red local']);
            }
        } catch (\Throwable $e) {
            // Nunca bloquear por fallo de geolocalización
            Log::debug("Geo lookup falló para IP {$ip}: " . $e->getMessage());
        }

        return $log;
    }

    /**
     * Registrar un error del sistema.
     */
    public static function registrarError(string $modulo, string $descripcion, ?\Throwable $e = null): self
    {
        $datos = $e ? [
            'exception' => get_class($e),
            'message'   => $e->getMessage(),
            'file'      => $e->getFile() . ':' . $e->getLine(),
            'trace'     => substr($e->getTraceAsString(), 0, 2000),
        ] : null;

        return static::registrar([
            'tipo'        => 'sistema',
            'nivel'       => 'error',
            'modulo'      => $modulo,
            'accion'      => 'error',
            'descripcion' => substr($descripcion, 0, 500),
            'datos_antes' => $datos,
        ]);
    }

    /* ─────────────────────────────────────────────
     *  Parsear User-Agent → texto legible
     * ───────────────────────────────────────────── */
    public static function parsearDispositivo(string $ua): string
    {
        if (empty($ua)) return 'Desconocido';

        // Detectar navegador
        $browser = 'Navegador desconocido';
        if (preg_match('/Edg[e\/]?\/([\d.]+)/i', $ua))           $browser = 'Edge ' . preg_replace('/.*Edg[e\/]?([\d]+).*/', '$1', $ua);
        elseif (preg_match('/OPR\/([\d.]+)/i', $ua))              $browser = 'Opera ' . preg_replace('/.*OPR\/([\d]+).*/', '$1', $ua);
        elseif (preg_match('/Chrome\/([\d]+)/i', $ua, $m))        $browser = 'Chrome ' . $m[1];
        elseif (preg_match('/Firefox\/([\d]+)/i', $ua, $m))       $browser = 'Firefox ' . $m[1];
        elseif (preg_match('/Safari\/([\d]+)/i', $ua) && !preg_match('/Chrome/i', $ua)) $browser = 'Safari';
        elseif (preg_match('/MSIE|Trident/i', $ua))               $browser = 'Internet Explorer';

        // Detectar SO
        $os = 'SO desconocido';
        if (preg_match('/Windows NT 10/i', $ua))       $os = 'Windows 10/11';
        elseif (preg_match('/Windows NT 6\.3/i', $ua))  $os = 'Windows 8.1';
        elseif (preg_match('/Windows NT 6\.1/i', $ua))  $os = 'Windows 7';
        elseif (preg_match('/Windows/i', $ua))           $os = 'Windows';
        elseif (preg_match('/Mac OS X ([\d_]+)/i', $ua, $m)) $os = 'macOS ' . str_replace('_', '.', $m[1]);
        elseif (preg_match('/Android ([\d.]+)/i', $ua, $m))  $os = 'Android ' . $m[1];
        elseif (preg_match('/iPhone|iPad/i', $ua))       $os = 'iOS';
        elseif (preg_match('/Linux/i', $ua))             $os = 'Linux';

        // Detectar si es móvil
        $tipo = preg_match('/Mobile|Android|iPhone|iPad/i', $ua) ? '📱' : '💻';

        return "{$tipo} {$browser} · {$os}";
    }

    /* ─────────────────────────────────────────────
     *  Obtener ubicación por IP usando ip-api.com
     * ───────────────────────────────────────────── */
    public static function obtenerUbicacion(string $ip): ?string
    {
        try {
            $response = Http::timeout(3)->get("http://ip-api.com/json/{$ip}", [
                'fields' => 'status,city,regionName,country',
                'lang'   => 'es',
            ]);

            if ($response->successful()) {
                $data = $response->json();
                if (($data['status'] ?? '') === 'success') {
                    $partes = array_filter([
                        $data['city'] ?? null,
                        $data['regionName'] ?? null,
                        $data['country'] ?? null,
                    ]);
                    return implode(', ', $partes) ?: null;
                }
            }
        } catch (\Throwable $e) {
            Log::debug("Geolocalización falló: " . $e->getMessage());
        }

        return null;
    }
}
