<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public static function permisosPorRol(string $rol): array
    {
        return match ($rol) {
            'administrador' => [
                'ver_dashboard' => true,
                'gestionar_productos' => true,
                'registrar_entrada' => true,
                'registrar_salida' => true,
                'registrar_merma' => true,
                'gestionar_creditos' => true,
                'ver_reportes' => true,
                'gestionar_usuarios' => true,
            ],
            'cajero' => [
                'ver_dashboard' => true,
                'gestionar_productos' => false,
                'registrar_entrada' => false,
                'registrar_salida' => true,
                'registrar_merma' => true,
                'gestionar_creditos' => true,
                'ver_reportes' => false,
                'gestionar_usuarios' => false,
            ],
            'almacenista' => [
                'ver_dashboard' => true,
                'gestionar_productos' => true,
                'registrar_entrada' => true,
                'registrar_salida' => true,
                'registrar_merma' => true,
                'gestionar_creditos' => false,
                'ver_reportes' => false,
                'gestionar_usuarios' => false,
            ],
            default => [],
        };
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Las credenciales proporcionadas son incorrectas.'],
            ]);
        }

        $token = $user->createToken('spa-token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'rol' => $user->rol,
                'permisos' => self::permisosPorRol($user->rol),
            ],
        ]);
    }

    public function me(Request $request)
    {
        $user = $request->user();
        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'rol' => $user->rol,
            'permisos' => self::permisosPorRol($user->rol),
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json(['message' => 'Sesión cerrada correctamente']);
    }
}
