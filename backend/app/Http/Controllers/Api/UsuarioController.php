<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UsuarioController extends Controller
{
    public function index()
    {
        return response()->json(
            User::select('id', 'name', 'email', 'rol', 'created_at')
                ->orderBy('id')
                ->get()
        );
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|unique:users,email',
            'rol' => ['required', Rule::in(['administrador', 'cajero', 'almacenista'])],
            'password' => 'required|string|min:6',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'rol' => $data['rol'],
            'password' => Hash::make($data['password']),
        ]);

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'rol' => $user->rol,
            'created_at' => $user->created_at,
        ], 201);
    }

    public function update(Request $request, User $usuario)
    {
        $data = $request->validate([
            'name' => 'sometimes|required|string|max:120',
            'email' => ['sometimes', 'required', 'email', Rule::unique('users', 'email')->ignore($usuario->id)],
            'rol' => ['sometimes', 'required', Rule::in(['administrador', 'cajero', 'almacenista'])],
            'password' => 'nullable|string|min:6',
        ]);

        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $usuario->update($data);

        return response()->json([
            'id' => $usuario->id,
            'name' => $usuario->name,
            'email' => $usuario->email,
            'rol' => $usuario->rol,
            'created_at' => $usuario->created_at,
        ]);
    }

    public function destroy(Request $request, User $usuario)
    {
        if ($request->user()?->id === $usuario->id) {
            throw ValidationException::withMessages([
                'usuario' => ['No puedes eliminar tu propio usuario administrador mientras tienes sesión activa.'],
            ]);
        }

        $usuario->tokens()->delete();
        $usuario->delete();

        return response()->json(['message' => 'Usuario eliminado correctamente.']);
    }
}
