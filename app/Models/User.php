<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use App\Traits\RegistraActividad;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles, RegistraActividad;

    protected static string $logModulo = 'usuarios';

    // Forzar guard 'web' para Spatie (los roles/permisos se crean con guard_name='web')
    // Sin esto, Sanctum hace que Spatie busque roles con guard 'sanctum' y falla.
    protected $guard_name = 'web';

    protected $fillable = [
        'name',
        'email',
        'password',
        'is_active',
        'unidad',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'unidad' => 'array',
        ];
    }
}
