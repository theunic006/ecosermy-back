<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Empleado;
use App\Models\SistemaPension;
use App\Models\Afp;
use Illuminate\Support\Facades\DB;

class MigrarDatosSistemaPension extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'empleados:migrar-sistema-pension';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Migra los datos de sistema_pensiones y afp_id a sistema_pension_id';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Iniciando migración de datos...');

        // Obtener todos los empleados
        $empleados = Empleado::whereNotNull('sistema_pensiones')->get();
        $this->info("Procesando {$empleados->count()} empleados...");

        $actualizados = 0;
        $aleatorios = 0;

        // Crear mapeo de AFPs (id viejo -> nombre)
        $afps = Afp::all()->keyBy('id');
        
        // Obtener sistemas de pensión por tipo
        $sistemasONP = SistemaPension::where('tipo', 'ONP')->pluck('id')->toArray();
        $sistemasAFP = SistemaPension::where('tipo', 'AFP')->pluck('id')->toArray();
        
        // Crear mapeo de Sistemas de Pensión
        $sistemasMap = [];
        SistemaPension::all()->each(function($sistema) use (&$sistemasMap) {
            // Mapear por nombre completo
            $sistemasMap[$sistema->nombre] = $sistema->id;
            
            // También mapear por tipo
            if ($sistema->tipo === 'ONP') {
                $sistemasMap['ONP'] = $sistema->id;
            }
        });

        foreach ($empleados as $empleado) {
            try {
                $sistemaPensionId = null;

                if ($empleado->sistema_pensiones === 'ONP') {
                    // Buscar el sistema ONP
                    $sistemaPensionId = $sistemasMap['ONP'] ?? null;
                    if (!$sistemaPensionId && !empty($sistemasONP)) {
                        $sistemaPensionId = $sistemasONP[0];
                    }
                } elseif ($empleado->sistema_pensiones === 'AFP') {
                    // Intentar buscar el AFP correspondiente
                    if ($empleado->afp_id) {
                        $afp = $afps->get($empleado->afp_id);
                        if ($afp) {
                            $sistemaPensionId = $sistemasMap[$afp->nombre] ?? null;
                        }
                    }
                    
                    // Si no se encontró, asignar aleatoriamente un sistema AFP
                    if (!$sistemaPensionId && !empty($sistemasAFP)) {
                        $sistemaPensionId = $sistemasAFP[array_rand($sistemasAFP)];
                        $aleatorios++;
                    }
                }

                if ($sistemaPensionId) {
                    $empleado->sistema_pension_id = $sistemaPensionId;
                    $empleado->save();
                    $actualizados++;
                    $this->line("✓ Empleado #{$empleado->id}: {$empleado->nombres}");
                }
            } catch (\Exception $e) {
                $this->error("✗ Error al procesar empleado #{$empleado->id}: {$e->getMessage()}");
            }
        }

        $this->newLine();
        $this->info("Migración completada:");
        $this->info("- Total actualizados: {$actualizados}");
        $this->info("- Asignados aleatoriamente: {$aleatorios}");

        return 0;
    }
}
