<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use App\Models\Empleado;
use App\Observers\EmpleadoObserver;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Registrar observer para tracking de cambios en empleados
        Empleado::observe(EmpleadoObserver::class);

        // Super admin: el rol Administrador tiene TODOS los permisos automáticamente
        Gate::before(function ($user, $ability) {
            return $user->hasRole('Administrador') ? true : null;
        });
    }
}
