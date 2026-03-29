<?php

namespace App\Observers;

use App\Models\Empleado;
use App\Models\EmpleadoCambio;
use App\Models\Cargo;
use App\Models\Area;
use App\Models\Turno;
use App\Models\SistemaPension;

class EmpleadoObserver
{
    /**
     * Campos que se rastrean automáticamente con sus labels
     */
    private array $camposTrackeados = [
        'cargo_id' => 'Cargo',
        'area_id' => 'Área',
        'sueldo_base' => 'Sueldo Base',
        'unidad' => 'Unidad',
        'turno_id' => 'Turno',
        'categoria' => 'Categoría',
        'tipo_contrato' => 'Tipo Contrato',
        'situacion_contractual' => 'Situación Contractual',
        'contrato_inicio' => 'Contrato Inicio',
        'contrato_fin' => 'Contrato Fin',
        'sistema_pension_id' => 'Sistema Pensión',
        'bono_regular' => 'Bono Regular',
    ];

    /**
     * Antes de actualizar: registrar los cambios en campos trackeados
     */
    public function updating(Empleado $empleado): void
    {
        $dirty = $empleado->getDirty();

        foreach ($this->camposTrackeados as $campo => $label) {
            if (array_key_exists($campo, $dirty)) {
                $valorAnterior = $empleado->getOriginal($campo);
                $valorNuevo = $dirty[$campo];

                // No registrar si ambos son null/vacío
                if (empty($valorAnterior) && empty($valorNuevo)) {
                    continue;
                }

                // No registrar si el valor no cambió realmente
                if ((string)$valorAnterior === (string)$valorNuevo) {
                    continue;
                }

                EmpleadoCambio::create([
                    'empleado_id' => $empleado->id,
                    'campo' => $campo,
                    'campo_label' => $label,
                    'valor_anterior' => $this->resolverValor($campo, $valorAnterior),
                    'valor_nuevo' => $this->resolverValor($campo, $valorNuevo),
                    'modificado_por' => auth()->id(),
                ]);
            }
        }
    }

    /**
     * Resolver valor legible para campos de relación (FK)
     */
    private function resolverValor(string $campo, $valor): ?string
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        return match ($campo) {
            'cargo_id' => Cargo::find($valor)?->nombre ?? "ID: {$valor}",
            'area_id' => Area::find($valor)?->nombre ?? "ID: {$valor}",
            'turno_id' => Turno::find($valor)?->nombre ?? "ID: {$valor}",
            'sistema_pension_id' => SistemaPension::find($valor)?->nombre ?? "ID: {$valor}",
            'sueldo_base', 'bono_regular' => 'S/ ' . number_format((float)$valor, 2),
            'contrato_inicio', 'contrato_fin' => $valor instanceof \DateTimeInterface
                ? $valor->format('d/m/Y')
                : (string)$valor,
            default => (string)$valor,
        };
    }
}
