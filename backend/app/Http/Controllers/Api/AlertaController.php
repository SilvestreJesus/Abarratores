<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lote;
use App\Models\Producto;
use Illuminate\Http\Request;

class AlertaController extends Controller
{
    public function index(Request $request)
    {
        $dias = $request->integer('dias', 7);
        $limiteFecha = now()->addDays($dias)->toDateString();

        $bajoStock = Producto::whereColumn('stock_actual', '<=', 'stock_minimo')
            ->orderBy('stock_actual', 'asc')
            ->get();

        $proximosCaducar = Lote::with('producto:id,nombre,categoria,ubicacion')
            ->where('cantidad_disponible', '>', 0)
            ->whereNotNull('fecha_caducidad')
            ->whereDate('fecha_caducidad', '<=', $limiteFecha)
            ->orderBy('fecha_caducidad', 'asc')
            ->get();

        return response()->json([
            'bajo_stock' => $bajoStock,
            'proximos_caducar' => $proximosCaducar,
            'resumen' => [
                'total_bajo_stock' => $bajoStock->count(),
                'total_proximos_caducar' => $proximosCaducar->count(),
            ],
        ]);
    }
}
