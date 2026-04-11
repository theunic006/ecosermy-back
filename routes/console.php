<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// ── Procesamiento diario de contratos ─────────────────────────────────────────
// DESHABILITADO: Se desactivó la ejecución automática porque la condición de
// verificación de renovación tenía un bug que causaba el cese masivo de empleados
// con contratos históricos marcados como VIGENTE sin fecha de vencimiento correcta.
// El bug fue corregido en ProcesarContratosDiario.php — reactivar tras verificar
// la integridad de los registros en contratos_historial.
//
// Schedule::command('contratos:procesar-diario')
//     ->dailyAt('00:05')
//     ->withoutOverlapping()
//     ->runInBackground()
//     ->appendOutputTo(storage_path('logs/contratos-diario.log'));

// ── Backup automático de BD: 00:00, 06:00, 12:00, 18:00 ──────────────────────
Schedule::command('backup:database --label=auto')
    ->cron('0 0,6,12,18 * * *')
    ->withoutOverlapping()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/backup.log'));
