<?php

namespace App\Console\Commands;

use App\Models\Empleado;
use App\Models\EmpleadoSueldoPeriodo;
use App\Models\Periodo;
use App\Models\PlanillaDetalle;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SincronizarSueldosPeriodos extends Command
{
    protected $signature   = 'sueldos:sincronizar';
    protected $description = 'Pobla empleado_sueldo_periodo desde planilla_detalles (histórico) y empleados.sueldo_base (futuros).';

    public function handle(): int
    {
        $this->info('Iniciando sincronización de sueldos por periodo...');

        // PASO 1: Cargar sueldos históricos desde planilla_detalles (periodos ya calculados)
        $this->info('Paso 1: Cargando histórico desde planilla_detalles...');

        $historicos = DB::table('planilla_detalles as pd')
            ->join('planillas as pl', 'pl.id', '=', 'pd.planilla_id')
            ->join('periodos as p', 'p.id', '=', 'pl.periodo_id')
            ->select('pd.empleado_id', 'p.id as periodo_id', 'pd.sueldo_base')
            ->orderBy('pd.empleado_id')
            ->orderBy('p.anio')
            ->orderBy('p.mes')
            ->get();

        $this->info("  → {$historicos->count()} registros en planilla_detalles");

        $bar = $this->output->createProgressBar($historicos->count());
        $bar->start();

        foreach ($historicos as $reg) {
            EmpleadoSueldoPeriodo::updateOrCreate(
                ['empleado_id' => $reg->empleado_id, 'periodo_id' => $reg->periodo_id],
                ['sueldo_base' => $reg->sueldo_base]
            );
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();

        // PASO 2: Para periodos sin planilla calculada (mes actual y futuros), usar empleados.sueldo_base
        $this->info('Paso 2: Completando periodos sin planilla con sueldo actual...');

        $hoy      = Carbon::now();
        $periodos = Periodo::where(function ($q) use ($hoy) {
            $q->where('anio', '>', $hoy->year)
              ->orWhere(function ($q2) use ($hoy) {
                  $q2->where('anio', $hoy->year)->where('mes', '>=', $hoy->month);
              });
        })->get();

        $empleados = Empleado::whereNull('fecha_cese')->select('id', 'sueldo_base')->get();

        $this->info("  → {$empleados->count()} empleados activos × {$periodos->count()} periodos futuros");

        foreach ($empleados as $empleado) {
            foreach ($periodos as $periodo) {
                EmpleadoSueldoPeriodo::updateOrCreate(
                    ['empleado_id' => $empleado->id, 'periodo_id' => $periodo->id],
                    ['sueldo_base' => $empleado->sueldo_base]
                );
            }
        }

        $total = EmpleadoSueldoPeriodo::count();
        $this->info("✅ Sincronización completada. Total registros en empleado_sueldo_periodo: {$total}");

        return self::SUCCESS;
    }
}
