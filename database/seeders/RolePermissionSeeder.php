<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Permisos por página/módulo
        $permisos = [
            // Dashboard
            'dashboard.ver',
            // Empleados / Personal
            'empleados.ver', 'empleados.crear', 'empleados.editar', 'empleados.eliminar',
            'empleados.editar_salarios', // legacy (backward compat)
            'empleados.editar_sueldo', 'empleados.editar_bono', 'empleados.editar_asig_familiar',
            // Cesados
            'cesados.ver',
            // Historial de Contratos
            'contratos.ver', 'contratos.editar',
            // Cambios de Personal
            'cambios_personal.ver',
            // Áreas
            'areas.ver', 'areas.crear', 'areas.editar', 'areas.eliminar',
            // Cargos
            'cargos.ver', 'cargos.crear', 'cargos.editar', 'cargos.eliminar',
            // Sistemas de Pensiones
            'pensiones.ver', 'pensiones.editar',
            // UIT
            'uit.ver', 'uit.editar',
            // Tareo
            'tareo.ver', 'tareo.editar', 'tareo.registrar_cese',
            // Tareo - restricción por año
            'tareo.editar_2019', 'tareo.editar_2020', 'tareo.editar_2021', 'tareo.editar_2022',
            'tareo.editar_2023', 'tareo.editar_2024', 'tareo.editar_2025', 'tareo.editar_2026',
            'tareo.editar_2027', 'tareo.editar_2028',
            // Tareo - restricción por mes
            'tareo.editar_mes_1', 'tareo.editar_mes_2', 'tareo.editar_mes_3', 'tareo.editar_mes_4',
            'tareo.editar_mes_5', 'tareo.editar_mes_6', 'tareo.editar_mes_7', 'tareo.editar_mes_8',
            'tareo.editar_mes_9', 'tareo.editar_mes_10', 'tareo.editar_mes_11', 'tareo.editar_mes_12',
            // Tareo - restricción por columna
            'tareo.editar_bono', 'tareo.editar_viaticos', 'tareo.editar_alimentacion',
            'tareo.editar_hora_extra', 'tareo.editar_adelanto',
            'tareo.editar_otros_desc', 'tareo.editar_cobro_vac',
            // Planilla
            'planilla.ver', 'planilla.editar', 'planilla.eliminar',
            // Boletas
            'boletas.ver',
            // Tarjeta de Tareo
            'tarjeta_tareo.ver',
            // Simulaciones (Cálculo Renta + Simulador 5ta)
            'simulaciones.ver',
            // Formato AFP
            'formato.ver',
            // Liquidaciones
            'liquidaciones.ver', 'liquidaciones.editar', 'liquidaciones.eliminar',
            // Vacaciones
            'vacaciones.ver', 'vacaciones.editar',
            // Reportes
            'reportes.ver', 'reportes.exportar',
            // Configuración
            'configuracion.ver', 'configuracion.editar',
            // Usuarios
            'usuarios.ver', 'usuarios.crear', 'usuarios.editar', 'usuarios.eliminar',
            // Roles
            'roles.ver', 'roles.crear', 'roles.editar', 'roles.eliminar',
            // Historial
            'historial.ver',
            // Tramas
            'tramas.ver',
        ];

        foreach ($permisos as $permiso) {
            Permission::firstOrCreate(['name' => $permiso, 'guard_name' => 'web']);
        }

        // Rol Administrador - TODOS los permisos (modo dios)
        $admin = Role::firstOrCreate(['name' => 'Administrador', 'guard_name' => 'web']);
        $admin->syncPermissions($permisos);

        // Rol RRHH
        $rrhh = Role::firstOrCreate(['name' => 'RRHH', 'guard_name' => 'web']);
        $rrhh->syncPermissions([
            'dashboard.ver',
            'empleados.ver', 'empleados.crear', 'empleados.editar',
            'empleados.editar_sueldo', 'empleados.editar_bono', 'empleados.editar_asig_familiar',
            'cesados.ver',
            'contratos.ver', 'contratos.editar',
            'cambios_personal.ver',
            'areas.ver', 'cargos.ver', 'pensiones.ver',
            'tareo.ver', 'tareo.editar',
            'tareo.editar_bono', 'tareo.editar_viaticos', 'tareo.editar_alimentacion',
            'tareo.editar_hora_extra', 'tareo.editar_adelanto',
            'tareo.editar_otros_desc', 'tareo.editar_cobro_vac',
            'planilla.ver',
            'boletas.ver',
            'tarjeta_tareo.ver',
            'vacaciones.ver', 'vacaciones.editar',
            'reportes.ver', 'reportes.exportar',
            'tramas.ver',
        ]);

        // Rol Supervisor
        $supervisor = Role::firstOrCreate(['name' => 'Supervisor', 'guard_name' => 'web']);
        $supervisor->syncPermissions([
            'dashboard.ver',
            'empleados.ver',
            'tareo.ver', 'tareo.editar',
            'reportes.ver',
        ]);

        // Rol Consulta
        $consulta = Role::firstOrCreate(['name' => 'Consulta', 'guard_name' => 'web']);
        $consulta->syncPermissions([
            'dashboard.ver',
            'empleados.ver',
            'tareo.ver',
            'planilla.ver',
            'boletas.ver',
            'reportes.ver',
        ]);
    }
}
