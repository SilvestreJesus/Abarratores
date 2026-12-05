<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['message' => 'No autenticado.'], 401);
        }

        if (! in_array($user->rol, $roles, true)) {
            return response()->json([
                'message' => "Acceso denegado. Tu rol ({$user->rol}) no tiene permiso para realizar esta acción.",
            ], 403);
        }

        return $next($request);
    }
}
