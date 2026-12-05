<?php

use App\Http\Controllers\Api\AlertaController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CreditoController;
use App\Http\Controllers\Api\MovimientoController;
use App\Http\Controllers\Api\ProductoController;
use App\Http\Controllers\Api\ReporteController;
use App\Http\Controllers\Api\UsuarioController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json([
    'status' => 'ok',
    'proyecto' => 'Abarrotes Izaguirre API',
]));

// Autenticación pública
Route::post('/login', [AuthController::class, 'login']);

// Rutas protegidas por token y rol según documento 3.2
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Consulta general (Todos los roles autenticados)
    Route::get('/productos', [ProductoController::class, 'index']);
    Route::get('/productos/{producto}', [ProductoController::class, 'show']);
    Route::get('/movimientos', [MovimientoController::class, 'index']);
    Route::get('/alertas', [AlertaController::class, 'index']);
    Route::get('/reportes/resumen', [ReporteController::class, 'resumen']);

    // Registrar movimientos (Todos pueden registrar salida/merma; entrada restringida a admin/almacenista)
    Route::post('/movimientos', [MovimientoController::class, 'store']);

    // Gestión de Catálogo (Administrador y Almacenista)
    Route::middleware('role:administrador,almacenista')->group(function () {
        Route::post('/productos', [ProductoController::class, 'store']);
        Route::put('/productos/{producto}', [ProductoController::class, 'update']);
        Route::patch('/productos/{producto}', [ProductoController::class, 'update']);
    });

    // Eliminar productos (Solo Administrador)
    Route::middleware('role:administrador')->group(function () {
        Route::delete('/productos/{producto}', [ProductoController::class, 'destroy']);
        Route::apiResource('usuarios', UsuarioController::class)->except(['show']);
    });

    // Ventas a Crédito y Abonos (Administrador y Cajero)
    Route::middleware('role:administrador,cajero')->group(function () {
        Route::get('/creditos', [CreditoController::class, 'index']);
        Route::post('/creditos', [CreditoController::class, 'store']);
        Route::post('/creditos/{cliente}/cargo', [CreditoController::class, 'agregarCargo']);
        Route::post('/creditos/{cliente}/abonos', [CreditoController::class, 'registrarAbono']);
    });
});
