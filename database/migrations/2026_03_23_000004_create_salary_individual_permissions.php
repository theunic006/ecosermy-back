<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        // Crear los 3 nuevos permisos individuales de salario
        $nuevosPermisos = [
            'empleados.editar_sueldo',
            'empleados.editar_bono',
            'empleados.editar_asig_familiar',
        ];

        foreach ($nuevosPermisos as $nombre) {
            Permission::firstOrCreate(['name' => $nombre, 'guard_name' => 'web']);
        }

        // Asignar los 3 nuevos permisos a todos los roles que ya tenían 'editar_salarios'
        $legacyPermiso = Permission::where('name', 'empleados.editar_salarios')->first();

        if ($legacyPermiso) {
            $rolesConLegacy = $legacyPermiso->roles;

            foreach ($rolesConLegacy as $rol) {
                foreach ($nuevosPermisos as $nombre) {
                    $permiso = Permission::where('name', $nombre)->first();
                    if ($permiso && !$rol->hasPermissionTo($nombre)) {
                        $rol->givePermissionTo($permiso);
                    }
                }
            }
        }

        // Limpiar caché de permisos
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Revocar los permisos nuevos de todos los roles
        $permisos = ['empleados.editar_sueldo', 'empleados.editar_bono', 'empleados.editar_asig_familiar'];

        foreach ($permisos as $nombre) {
            $permiso = Permission::where('name', $nombre)->first();
            if ($permiso) {
                $permiso->roles()->detach();
                $permiso->delete();
            }
        }

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
