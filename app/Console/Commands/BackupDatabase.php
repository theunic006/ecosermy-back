<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BackupDatabase extends Command
{
    protected $signature   = 'backup:database {--label=auto : Etiqueta del backup (auto|manual)}';
    protected $description = 'Genera un backup completo de la base de datos (dump PHP puro, sin mysqldump)';

    public function handle(): int
    {
        $label   = $this->option('label') ?? 'auto';
        $fecha   = now()->format('d-m-y_Hi');
        $dir     = storage_path('app/backups');
        $file    = "{$dir}/backup-{$fecha}-{$label}.sql";

        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $this->info("Iniciando backup [{$label}]...");

        $ok = $this->dumpDatabase($file);

        if (!$ok || !file_exists($file) || filesize($file) < 100) {
            $this->error('El backup falló o el archivo está vacío.');
            Log::error("Backup [{$label}] falló. Archivo: {$file}");
            return Command::FAILURE;
        }

        $size = $this->formatBytes(filesize($file));
        $this->info("✅ Backup creado: " . basename($file) . " ({$size})");
        Log::info("Backup [{$label}] creado: " . basename($file) . " ({$size})");

        // Limpiar backups automáticos viejos (mantener los últimos 30)
        if ($label === 'auto') {
            $this->limpiarAntiguos($dir, 30);
        }

        return Command::SUCCESS;
    }

    // ─── Dump PHP puro (sin mysqldump) ───────────────────────────────────────

    private function dumpDatabase(string $path): bool
    {
        try {
            $pdo = DB::connection()->getPdo();
            $db  = config('database.connections.mysql.database');

            $handle = fopen($path, 'w');
            if (!$handle) {
                $this->error("No se pudo crear el archivo: {$path}");
                return false;
            }

            // Cabecera
            fwrite($handle, "-- ============================================================\n");
            fwrite($handle, "-- ECOSERMY Planillas - Backup de Base de Datos\n");
            fwrite($handle, "-- Generado : " . now()->format('Y-m-d H:i:s') . "\n");
            fwrite($handle, "-- Base     : {$db}\n");
            fwrite($handle, "-- ============================================================\n\n");
            fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n");
            fwrite($handle, "SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n");
            fwrite($handle, "SET NAMES utf8mb4;\n\n");

            // Listar tablas
            $tables = DB::select('SHOW TABLES');

            foreach ($tables as $tableRow) {
                $tableName = array_values((array)$tableRow)[0];
                $this->line("  » {$tableName}");

                // Estructura
                fwrite($handle, "-- ------------------------------------------------------------\n");
                fwrite($handle, "-- Tabla: `{$tableName}`\n");
                fwrite($handle, "-- ------------------------------------------------------------\n");
                fwrite($handle, "DROP TABLE IF EXISTS `{$tableName}`;\n");

                $createResult = DB::select("SHOW CREATE TABLE `{$tableName}`");
                $createSql    = array_values((array)$createResult[0])[1];
                fwrite($handle, $createSql . ";\n\n");

                // Datos (en chunks de 200 para no saturar memoria)
                $count = DB::table($tableName)->count();
                if ($count > 0) {
                    $columns = array_keys((array)DB::table($tableName)->first());
                    $colList = '`' . implode('`, `', $columns) . '`';
                    $written = false;

                    DB::table($tableName)->orderByRaw('1')->chunk(200, function ($rows) use ($handle, $tableName, $colList, $pdo, &$written) {
                        $vals = $rows->map(function ($row) use ($pdo) {
                            $parts = array_map(function ($v) use ($pdo) {
                                if ($v === null) return 'NULL';
                                if (is_int($v) || is_float($v)) return $v;
                                return $pdo->quote((string)$v);
                            }, array_values((array)$row));
                            return '(' . implode(', ', $parts) . ')';
                        })->all();

                        fwrite($handle, "INSERT INTO `{$tableName}` ({$colList}) VALUES\n");
                        fwrite($handle, implode(",\n", $vals) . ";\n");
                        $written = true;
                    });

                    if ($written) {
                        fwrite($handle, "\n");
                    }
                }
            }

            fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
            fclose($handle);

            return true;

        } catch (\Throwable $e) {
            Log::error('BackupDatabase::dumpDatabase error: ' . $e->getMessage());
            $this->error('Excepción: ' . $e->getMessage());
            return false;
        }
    }

    // ─── Eliminar backups automáticos antiguos ────────────────────────────────

    private function limpiarAntiguos(string $dir, int $mantener): void
    {
        $archivos = glob($dir . '/backup-*-auto.sql');
        if (!$archivos || count($archivos) <= $mantener) return;

        // Ordenar por fecha de modificación (más recientes primero)
        usort($archivos, fn($a, $b) => filemtime($b) - filemtime($a));

        foreach (array_slice($archivos, $mantener) as $viejo) {
            unlink($viejo);
            $this->line("  🗑 Eliminado (antiguo): " . basename($viejo));
        }
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1073741824) return number_format($bytes / 1073741824, 2) . ' GB';
        if ($bytes >= 1048576)   return number_format($bytes / 1048576, 2) . ' MB';
        if ($bytes >= 1024)      return number_format($bytes / 1024, 2) . ' KB';
        return $bytes . ' B';
    }
}
