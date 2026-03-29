<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// ── Procesamiento diario de contratos ─────────────────────────────────────────
// Corre todos los días a las 00:05 para:
//   1. Activar contratos cuya fecha_inicio = hoy (y actualizar datos del empleado)
//   2. Cesar empleados cuyo contrato venció ayer/antes sin renovación
Schedule::command('contratos:procesar-diario')
    ->dailyAt('00:05')
    ->withoutOverlapping()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/contratos-diario.log'));
