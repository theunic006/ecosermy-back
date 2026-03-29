<?php

namespace App\Console\Commands;

use App\Services\TareoService;
use App\Models\Periodo;
use Illuminate\Console\Command;

class ActualizarTotalesTareo extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tareo:actualizar-totales {--mes=} {--anio=} {--todos}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Actualiza los totales mensuales del tareo en la base de datos';

    /**
     * Execute the console command.
     */
    public function handle(TareoService $tareoService)
    {
        if ($this->option('todos')) {
            // Actualizar todos los periodos
            $periodos = Periodo::all();
            
            if ($periodos->isEmpty()) {
                $this->error('No hay periodos registrados en la base de datos.');
                return 1;
            }

            $this->info("Actualizando totales para {$periodos->count()} periodos...");
            
            $bar = $this->output->createProgressBar($periodos->count());
            $bar->start();

            foreach ($periodos as $periodo) {
                $tareoService->actualizarDiasRedondeadosPorMes($periodo->mes, $periodo->anio);
                $bar->advance();
            }

            $bar->finish();
            $this->newLine();
            $this->info('✅ Totales actualizados correctamente para todos los periodos.');
            
        } else {
            // Actualizar un periodo específico
            $mes = $this->option('mes') ?? date('n');
            $anio = $this->option('anio') ?? date('Y');

            $this->info("Actualizando totales para {$mes}/{$anio}...");
            
            $tareoService->actualizarDiasRedondeadosPorMes($mes, $anio);
            
            $this->info("✅ Totales actualizados correctamente para {$mes}/{$anio}.");
        }

        return 0;
    }
}
