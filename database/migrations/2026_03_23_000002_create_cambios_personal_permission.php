<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // Crear el permiso cambios_personal.ver si no existe (seguro en producción)
        if (class_exists(\Spatie\Permission\Models\Permission::class)) {
            \Spatie\Permission\Models\Permission::firstOrCreate([
                'name'       => 'cambios_personal.ver',
                'guard_name' => 'web',
            ]);
        }
    }

    public function down(): void
    {
        if (class_exists(\Spatie\Permission\Models\Permission::class)) {
            \Spatie\Permission\Models\Permission::where('name', 'cambios_personal.ver')->delete();
        }
    }
};
