<?php

namespace App\Console\Commands;

use App\Services\PlanillaService;
use Illuminate\Console\Command;

class RecalcularPlanilla extends Command
{
    protected $signature = 'planilla:recalcular {mes} {anio}';
    protected $description = 'Recalcular planilla de un mes/año';

    public function handle(PlanillaService $service)
    {
        $mes = (int) $this->argument('mes');
        $anio = (int) $this->argument('anio');

        $this->info("Recalculando planilla {$mes}/{$anio}...");

        // Autenticar como admin para el cálculo
        $admin = \App\Models\User::first();
        if ($admin) {
            auth()->login($admin);
        }

        $planilla = $service->calcularPlanilla($mes, $anio);

        $this->info("Planilla calculada. Trabajadores: {$planilla->total_trabajadores}");

        $detalles = $planilla->detalles()->where('remuneracion_computable', '>', 0)->get();
        $this->info("Con remuneración > 0: {$detalles->count()}");

        foreach ($detalles->take(10) as $d) {
            $this->line("  Emp#{$d->empleado_id} | RemComp: {$d->remuneracion_computable} | 5ta: {$d->quinta_categoria} | Neto: {$d->neto_pagar}");
        }

        return 0;
    }
}
