<?php

namespace App\Console\Commands;

use App\Services\TareoService;
use Illuminate\Console\Command;

class RecalcularTotalesTareo extends Command
{
    protected $signature = 'tareo:recalcular {mes} {anio}';
    protected $description = 'Recalcular totales de tareo para un mes específico';

    public function handle(TareoService $tareoService)
    {
        $mes = $this->argument('mes');
        $anio = $this->argument('anio');

        $this->info("Recalculando totales para {$mes}/{$anio}...");
        
        $tareoService->actualizarDiasRedondeadosPorMes($mes, $anio);
        
        $this->info("✓ Totales recalculados exitosamente");
        
        return 0;
    }
}
