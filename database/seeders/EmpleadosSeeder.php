<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Empleado;
use App\Models\Cargo;
use App\Models\Area;
use App\Models\Turno;
use App\Models\Afp;

class EmpleadosSeeder extends Seeder
{
    public function run(): void
    {
        // Obtener IDs de registros existentes
        $cargos = Cargo::pluck('id')->toArray();
        $areas = Area::pluck('id')->toArray();
        $turnos = Turno::pluck('id')->toArray();
        $afps = Afp::pluck('id')->toArray();

        $nombresM = [
            'Juan Carlos', 'Pedro Luis', 'José Manuel', 'Luis Alberto', 'Carlos Alberto',
            'Miguel Ángel', 'Roberto Carlos', 'Daniel Eduardo', 'Fernando José', 'Ricardo Andrés',
            'Diego Alejandro', 'Javier Antonio', 'Manuel Enrique', 'Andrés Felipe', 'Sebastián David',
            'Alejandro José', 'Francisco Javier', 'Antonio Manuel', 'Raúl Eduardo', 'Óscar David',
            'Víctor Hugo', 'César Augusto', 'Ángel Gabriel', 'Sergio Rafael', 'Mario Alberto',
            'Jorge Luis', 'Héctor Manuel', 'Pablo Andrés', 'Ernesto José', 'Guillermo Antonio',
            'Eduardo Martín', 'Enrique Carlos', 'Gonzalo Luis', 'Marcos Antonio', 'Leonardo Daniel',
            'Rafael Ignacio', 'Alberto José', 'Rodrigo Felipe', 'Mauricio Alejandro', 'Ignacio Miguel',
            'Salvador René', 'Jaime Eduardo', 'Arturo Manuel', 'Ramón Carlos', 'Emilio José',
            'Tomás Javier', 'Felipe Eduardo', 'Enzo Gabriel', 'Bruno Matías', 'Adrián Fernando'
        ];

        $nombresF = [
            'María Elena', 'Ana Patricia', 'Carmen Rosa', 'Rosa María', 'Patricia Isabel',
            'Sofía Alejandra', 'Lucía Fernanda', 'Gabriela Cristina', 'Valentina Andrea', 'Camila Beatriz',
            'Isabel Cristina', 'Laura Sofía', 'Andrea Carolina', 'Carolina Isabel', 'Diana Patricia',
            'Claudia Marcela', 'Sandra Milena', 'Beatriz Elena', 'Cristina María', 'Elena Victoria',
            'Fernanda Lucía', 'Mariana José', 'Daniela Andrea', 'Natalia Sofía', 'Paula Andrea',
            'Cecilia María', 'Teresa Isabel', 'Mercedes Rosa', 'Mónica Andrea', 'Silvia Patricia',
            'Adriana Lucía', 'Julia María', 'Verónica Isabel', 'Irene Cristina', 'Raquel Elena',
            'Gloria María', 'Alicia Rosa', 'Rocío Patricia', 'Pilar Isabel', 'Amparo María',
            'Dolores Carmen', 'Inmaculada Rosa', 'Concepción María', 'Soledad Isabel', 'Angélica Patricia',
            'Lorena Andrea', 'Vanessa Cristina', 'Jessica María', 'Melissa Andrea', 'Nicole Sofía'
        ];

        $apellidosP = [
            'García', 'Rodríguez', 'Martínez', 'Hernández', 'López', 'González', 'Pérez', 'Sánchez',
            'Ramírez', 'Torres', 'Flores', 'Díaz', 'Castro', 'Morales', 'Reyes', 'Jiménez',
            'Ortiz', 'Ruiz', 'Romero', 'Navarro', 'Gutiérrez', 'Herrera', 'Silva', 'Medina',
            'Chávez', 'Vargas', 'Vega', 'Mendoza', 'Ríos', 'Rojas', 'Campos', 'Cruz',
            'Paredes', 'Salazar', 'Ramos', 'Aguilar', 'Carrillo', 'Delgado', 'Peña', 'Cortés'
        ];

        $apellidosM = [
            'Pérez', 'López', 'Sánchez', 'Gómez', 'Fernández', 'Ramírez', 'Torres', 'Díaz',
            'Flores', 'Castro', 'Morales', 'Reyes', 'Jiménez', 'Ortiz', 'Ruiz', 'Romero',
            'Navarro', 'Gutiérrez', 'Herrera', 'Silva', 'Medina', 'Chávez', 'Vargas', 'Vega',
            'Mendoza', 'Ríos', 'Rojas', 'Campos', 'Cruz', 'Paredes', 'Salazar', 'Ramos',
            'Aguilar', 'Carrillo', 'Delgado', 'Peña', 'Cortés', 'Molina', 'Villanueva', 'Espinoza'
        ];

        $calles = [
            'Av. Los Pinos', 'Jr. Las Flores', 'Calle Los Olivos', 'Av. Principal', 'Jr. Central',
            'Calle Secundaria', 'Av. Industrial', 'Jr. Comercio', 'Calle Real', 'Av. Universitaria',
            'Jr. Unión', 'Calle Lima', 'Av. Colonial', 'Jr. Cusco', 'Calle Arequipa',
            'Av. Venezuela', 'Jr. Ayacucho', 'Calle Junín', 'Av. Grau', 'Jr. Tacna',
            'Av. Los Laureles', 'Calle Las Magnolias', 'Jr. Los Tulipanes', 'Av. Los Álamos',
            'Calle San Martín', 'Av. Bolognesi', 'Jr. Piérola', 'Calle Garcilaso', 'Av. Pardo'
        ];

        $distritos = [
            'San Isidro', 'Miraflores', 'Surco', 'La Molina', 'San Borja', 'Barranco',
            'Cercado', 'Lince', 'Jesús María', 'Pueblo Libre', 'Breña', 'Magdalena',
            'Callao', 'San Miguel', 'Surquillo', 'La Victoria', 'Rímac', 'Chorrillos',
            'San Juan de Miraflores', 'Villa El Salvador', 'San Juan de Lurigancho', 'Los Olivos',
            'Independencia', 'Comas', 'San Martín de Porres', 'Ate', 'Santa Anita'
        ];

        $bancos = ['BCP', 'BBVA', 'Interbank', 'Scotiabank', 'Banco de la Nación', 'BanBif', 'Banbif', 'Pichincha'];
        
        $situaciones = ['VIGENTE', 'VIGENTE', 'VIGENTE', 'VIGENTE', 'VIGENTE', 'VIGENTE', 'NUEVO'];
        
        // Obtener el último código de trabajador para continuar la secuencia
        $ultimoEmpleado = Empleado::orderBy('codigo_trabajador', 'desc')->first();
        $ultimoNumero = $ultimoEmpleado ? intval(substr($ultimoEmpleado->codigo_trabajador, -4)) : 0;

        for ($i = 0; $i < 100; $i++) {
            $sistemaPensiones = rand(0, 1) ? 'AFP' : 'ONP';
            $fechaIngreso = now()->subDays(rand(30, 1825)); // Entre 1 mes y 5 años
            $situacion = $situaciones[array_rand($situaciones)];
            
            // Generar DNI único de 8 dígitos
            do {
                $dni = str_pad(rand(10000000, 99999999), 8, '0', STR_PAD_LEFT);
            } while (Empleado::where('dni', $dni)->exists());
            
            // Generar código de trabajador secuencial
            $codigoTrabajador = 'ECO' . date('Y') . str_pad($ultimoNumero + $i + 1, 4, '0', STR_PAD_LEFT);
            
            // Alternar entre nombres masculinos y femeninos
            $esMasculino = rand(0, 1);
            $nombres = $esMasculino ? $nombresM[array_rand($nombresM)] : $nombresF[array_rand($nombresF)];
            $apellidos = $apellidosP[array_rand($apellidosP)] . ' ' . $apellidosM[array_rand($apellidosM)];
            $direccion = $calles[array_rand($calles)] . ' ' . rand(100, 999) . ', ' . $distritos[array_rand($distritos)];

            Empleado::create([
                'codigo_trabajador' => $codigoTrabajador,
                'apellidos' => $apellidos,
                'nombres' => $nombres,
                'dni' => $dni,
                'fecha_nacimiento' => now()->subYears(rand(22, 55))->subDays(rand(0, 364)),
                'direccion' => $direccion,
                'celular' => '9' . rand(10000000, 99999999),
                
                // Datos laborales
                'cargo_id' => $cargos[array_rand($cargos)],
                'area_id' => $areas[array_rand($areas)],
                'turno_id' => $turnos[array_rand($turnos)],
                'sueldo_base' => rand(1500, 8000),
                'fecha_ingreso' => $fechaIngreso,
                'situacion_contractual' => $situacion,
                'contrato_inicio' => $fechaIngreso,
                'contrato_fin' => $situacion === 'VIGENTE' ? $fechaIngreso->copy()->addYear() : null,
                
                // Datos de beneficios
                'tiene_asignacion_familiar' => rand(0, 1) ? true : false,
                'sistema_pensiones' => $sistemaPensiones,
                'afp_id' => $sistemaPensiones === 'AFP' ? $afps[array_rand($afps)] : null,
                'cuspp' => $sistemaPensiones === 'AFP' ? 'C' . rand(10000000, 99999999) . rand(10, 99) : null,
                'essalud_vida' => rand(0, 1) ? true : false,
                'banco' => $bancos[array_rand($bancos)],
                'cuenta_haberes' => rand(100000000000, 999999999999),
                'cci' => '002' . rand(10000000000000, 99999999999999),
                
                // Metadatos
                'observaciones' => rand(0, 3) === 0 ? 'Empleado destacado en su área' : null,
            ]);
        }

        $this->command->info('✓ 100 empleados adicionales creados exitosamente');
    }
}
