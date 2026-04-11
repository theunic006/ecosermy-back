<?php

namespace App\Console\Commands;

use App\Models\ContratoHistorial;
use App\Models\Empleado;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcesarContratosDiario extends Command
{
    protected $signature   = 'contratos:procesar-diario {--dry-run : Simula sin guardar cambios}';
    protected $description = 'Activa contratos nuevos al llegar su fecha e inicio, y cesa empleados sin renovación al vencer su contrato.';

    public function handle(): int
    {
        $hoy    = Carbon::today();
        $dryRun = $this->option('dry-run');
        $modo   = $dryRun ? '[DRY-RUN] ' : '';

        $this->info("{$modo}Procesando contratos al " . $hoy->format('d/m/Y') . '...');

        $activados = 0;
        $cesados   = 0;

        DB::transaction(function () use ($hoy, $dryRun, &$activados, &$cesados) {

            // ─────────────────────────────────────────────────────────────
            // PASO 1: Activar contratos futuros cuya fecha_inicio = hoy
            // ─────────────────────────────────────────────────────────────
            // Buscar contratos VIGENTE que arrancan HOY (pre-renovaciones guardadas)
            $contratosNuevos = ContratoHistorial::with('empleado')
                ->where('situacion', 'VIGENTE')
                ->whereDate('fecha_inicio', $hoy)
                ->get();

            foreach ($contratosNuevos as $contrato) {
                $empleado = $contrato->empleado;
                if (!$empleado) continue;

                // Solo procesar si el empleado aún tiene los datos del contrato anterior
                // (evitar re-procesar si ya fue actualizado manualmente)
                $yaActualizado = $empleado->contrato_inicio
                    && Carbon::parse($empleado->contrato_inicio)->isSameDay($hoy);

                if ($yaActualizado) continue;

                $this->line("  ▶ Activando contrato #{$contrato->contrato_numero} de {$empleado->apellidos}, {$empleado->nombres} (desde {$hoy->format('d/m/Y')})");

                if (!$dryRun) {
                    // Cerrar el contrato anterior si ya venció
                    ContratoHistorial::where('empleado_id', $empleado->id)
                        ->where('situacion', 'VIGENTE')
                        ->where('id', '!=', $contrato->id)
                        ->whereNotNull('fecha_fin')
                        ->where('fecha_fin', '<', $hoy->toDateString())
                        ->each(function ($anterior) {
                            $anterior->update([
                                'situacion'   => 'CESADO',
                                'fecha_cese'  => $anterior->fecha_fin,
                                'motivo_cese' => 'Fin de contrato',
                            ]);
                        });

                    // Actualizar datos del empleado con los del nuevo contrato
                    $updateEmpleado = [
                        'situacion_contractual' => 'VIGENTE',
                        'contrato_inicio'       => $contrato->fecha_inicio,
                        'contrato_fin'          => $contrato->fecha_fin,
                        'fecha_cese'            => null,
                        'motivo_cese'           => null,
                        'sueldo_base'           => $contrato->sueldo,
                    ];

                    // Actualizar cargo y área si el contrato los trae
                    if ($contrato->cargo) {
                        $cargo = \App\Models\Cargo::where('nombre', $contrato->cargo)->first();
                        if ($cargo) $updateEmpleado['cargo_id'] = $cargo->id;
                    }
                    if ($contrato->area) {
                        $area = \App\Models\Area::where('nombre', $contrato->area)->first();
                        if ($area) $updateEmpleado['area_id'] = $area->id;
                    }

                    $empleado->update($updateEmpleado);

                    Log::info("contratos:procesar-diario — Activado contrato #{$contrato->id} para empleado #{$empleado->id} ({$empleado->apellidos})");
                }

                $activados++;
            }

            // ─────────────────────────────────────────────────────────────
            // PASO 2: Cesar empleados con contrato vencido sin renovación
            // ─────────────────────────────────────────────────────────────
            // Condición: contrato VIGENTE con fecha_fin < hoy, empleado aún VIGENTE,
            //            y NO existe un contrato posterior (con fecha_inicio >= hoy)
            $contratosVencidos = ContratoHistorial::with('empleado')
                ->where('situacion', 'VIGENTE')
                ->whereNotNull('fecha_fin')
                ->where('fecha_fin', '<', $hoy->toDateString())
                ->get();

            foreach ($contratosVencidos as $contrato) {
                $empleado = $contrato->empleado;
                if (!$empleado) continue;
                if ($empleado->situacion_contractual === 'CESADO') continue;

                // Verificar que NO haya un contrato vigente:
                //   a) Con fecha_inicio >= hoy (renovación futura o de hoy)
                //   b) Ya activo: fecha_inicio <= hoy Y (sin fecha_fin o fecha_fin >= hoy)
                $tieneRenovacion = ContratoHistorial::where('empleado_id', $empleado->id)
                    ->where('situacion', 'VIGENTE')
                    ->where('id', '!=', $contrato->id)
                    ->where(function ($q) use ($hoy) {
                        $q->where('fecha_inicio', '>=', $hoy->toDateString()) // renovación futura
                          ->orWhere(function ($q2) use ($hoy) {
                              $q2->where('fecha_inicio', '<=', $hoy->toDateString()) // ya empezó
                                 ->where(function ($q3) use ($hoy) {
                                     $q3->whereNull('fecha_fin')                           // indefinido
                                        ->orWhere('fecha_fin', '>=', $hoy->toDateString()); // aún vigente
                                 });
                          });
                    })
                    ->exists();

                if ($tieneRenovacion) continue;

                $this->line("  ⛔ Cesando por vencimiento: {$empleado->apellidos}, {$empleado->nombres} (contrato venció el " . Carbon::parse($contrato->fecha_fin)->format('d/m/Y') . ')');

                if (!$dryRun) {
                    // Marcar el historial como CESADO
                    $contrato->update([
                        'situacion'   => 'CESADO',
                        'fecha_cese'  => $contrato->fecha_fin,
                        'motivo_cese' => 'Término de contrato',
                    ]);

                    // Marcar al empleado como CESADO
                    $empleado->update([
                        'situacion_contractual' => 'CESADO',
                        'fecha_cese'            => $contrato->fecha_fin,
                        'motivo_cese'           => 'Término de contrato',
                    ]);

                    Log::info("contratos:procesar-diario — Cesado empleado #{$empleado->id} ({$empleado->apellidos}) por vencimiento contrato #{$contrato->id}");
                }

                $cesados++;
            }
        });

        $this->newLine();
        $this->info("✅ Proceso completado:");
        $this->line("   • Contratos activados : {$activados}");
        $this->line("   • Empleados cesados    : {$cesados}");

        return Command::SUCCESS;
    }
}
