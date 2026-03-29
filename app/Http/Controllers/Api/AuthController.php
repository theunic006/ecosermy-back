<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActividadLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Login
     */
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            ActividadLog::registrar([
                'user_id'     => $user?->id,
                'user_nombre' => $user ? $user->name : $request->email,
                'modulo'      => 'autenticacion',
                'accion'      => 'login_fallido',
                'descripcion' => "Intento de login fallido para: {$request->email}",
                'nivel'       => 'warning',
            ]);

            throw ValidationException::withMessages([
                'email' => ['Las credenciales proporcionadas son incorrectas.'],
            ]);
        }

        if (!$user->is_active) {
            ActividadLog::registrar([
                'user_id'     => $user->id,
                'user_nombre' => $user->name,
                'modulo'      => 'autenticacion',
                'accion'      => 'login_bloqueado',
                'descripcion' => "Login bloqueado (cuenta desactivada): {$user->name}",
                'nivel'       => 'warning',
            ]);

            throw ValidationException::withMessages([
                'email' => ['Tu cuenta ha sido desactivada. Contacta al administrador.'],
            ]);
        }

        $token = $user->createToken('auth-token')->plainTextToken;

        // Registrar inicio de sesión exitoso
        ActividadLog::registrar([
            'user_id'     => $user->id,
            'user_nombre' => $user->name,
            'modulo'      => 'autenticacion',
            'accion'      => 'login',
            'descripcion' => "Inicio de sesión: {$user->name} ({$user->email})",
        ]);

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'unidad' => $user->unidad,
                'roles' => $user->getRoleNames()->toArray(),
                'permissions' => $user->getAllPermissions()->pluck('name')->toArray(),
            ],
            'token' => $token,
        ]);
    }

    /**
     * Logout
     */
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        ActividadLog::registrar([
            'user_id'     => $user->id,
            'user_nombre' => $user->name,
            'modulo'      => 'autenticacion',
            'accion'      => 'logout',
            'descripcion' => "Cierre de sesión: {$user->name}",
        ]);

        $user->currentAccessToken()->delete();
        return response()->json(['message' => 'Sesión cerrada correctamente.']);
    }

    /**
     * Logout de todos los usuarios (revocar todos los tokens)
     */
    public function logoutAll(Request $request): JsonResponse
    {
        $admin = $request->user();

        // Eliminar todos los tokens de todos los usuarios
        \Laravel\Sanctum\PersonalAccessToken::query()->delete();

        ActividadLog::registrar([
            'user_id'     => $admin->id,
            'user_nombre' => $admin->name,
            'modulo'      => 'autenticacion',
            'accion'      => 'logout_all',
            'descripcion' => "Cierre de sesión masivo ejecutado por: {$admin->name}",
        ]);

        return response()->json(['message' => 'Todos los usuarios han sido desconectados.']);
    }

    /**
     * Obtener usuario autenticado
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'unidad' => $user->unidad,
            'roles' => $user->getRoleNames()->toArray(),
            'permissions' => $user->getAllPermissions()->pluck('name')->toArray(),
        ]);
    }

    /**
     * Cambiar contraseña
     */
    public function changePassword(Request $request): JsonResponse
    {
        $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['La contraseña actual es incorrecta.'],
            ]);
        }

        $user->update(['password' => Hash::make($request->password)]);

        return response()->json(['message' => 'Contraseña actualizada correctamente.']);
    }
}
