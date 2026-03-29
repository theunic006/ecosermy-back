<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActividadLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    private const ADMIN_EMAIL = 'admin@ecosermy.com';

    public function index(): JsonResponse
    {
        $users = User::with('roles')->withCount('tokens')->orderBy('name')->get();
        return response()->json($users);
    }

    public function logoutUser(User $user): JsonResponse
    {
        $tokensEliminados = $user->tokens()->count();
        $user->tokens()->delete();

        ActividadLog::registrar([
            'user_id'     => auth()->id(),
            'user_nombre' => auth()->user()->name,
            'modulo'      => 'usuarios',
            'accion'      => 'logout_usuario',
            'descripcion' => "Sesi\u00f3n cerrada forzosamente para: {$user->name} ({$tokensEliminados} token(s) revocado(s))",
        ]);

        return response()->json([
            'message'      => "Sesi\u00f3n de {$user->name} cerrada correctamente.",
            'tokens_count' => 0,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users',
            'password' => 'required|string|min:6',
            'roles' => 'array',
            'roles.*' => 'string|exists:roles,name',
            'unidad' => 'nullable|array',
            'unidad.*' => 'string|max:100',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'unidad' => ($request->unidad && count($request->unidad) > 0) ? $request->unidad : null,
        ]);

        if ($request->roles) {
            $user->syncRoles($request->roles);
        }

        return response()->json($user->load('roles'), 201);
    }

    public function show(User $user): JsonResponse
    {
        return response()->json($user->load('roles'));
    }

    public function update(Request $request, User $user): JsonResponse
    {
        // Proteger cuenta admin: no cambiar email ni quitar rol Administrador
        if ($user->email === self::ADMIN_EMAIL) {
            if ($request->email && $request->email !== self::ADMIN_EMAIL) {
                return response()->json(['message' => 'No se puede cambiar el email de la cuenta administrador principal.'], 403);
            }
            if ($request->has('roles') && !in_array('Administrador', $request->roles ?? [])) {
                return response()->json(['message' => 'No se puede quitar el rol Administrador de la cuenta principal.'], 403);
            }
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:6',
            'roles' => 'array',
            'roles.*' => 'string|exists:roles,name',
            'unidad' => 'nullable|array',
            'unidad.*' => 'string|max:100',
        ]);

        $data = [
            'name' => $request->name,
            'email' => $request->email,
            'unidad' => ($request->unidad && count($request->unidad) > 0) ? $request->unidad : null,
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        if ($request->has('roles')) {
            $user->syncRoles($request->roles);
        }

        return response()->json($user->load('roles'));
    }

    public function destroy(User $user): JsonResponse
    {
        if ($user->email === self::ADMIN_EMAIL) {
            return response()->json(['message' => 'La cuenta administrador principal no puede ser eliminada.'], 403);
        }

        if ($user->id === auth()->id()) {
            return response()->json(['message' => 'No puedes eliminar tu propia cuenta.'], 403);
        }

        $user->delete();
        return response()->json(null, 204);
    }

    public function toggleStatus(User $user): JsonResponse
    {
        if ($user->email === self::ADMIN_EMAIL) {
            return response()->json(['message' => 'La cuenta administrador principal no puede ser desactivada.'], 403);
        }

        $user->update(['is_active' => !$user->is_active]);
        return response()->json($user);
    }
}
