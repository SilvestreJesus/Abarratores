<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lote;
use App\Models\Movimiento;
use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MovimientoController extends Controller
{
    public function index(Request $request)
    {
        $query = Movimiento::with(['producto:id,nombre,categoria', 'usuario:id,name,rol'])
            ->latest();

        if ($request->filled('tipo')) {
            $query->where('tipo', $request->string('tipo'));
        }

        if ($request->filled('producto_id')) {
            $query->where('producto_id', $request->integer('producto_id'));
        }

        return response()->json($query->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'producto_id' => 'required|exists:productos,id',
            'tipo' => 'required|in:entrada,salida,merma',
            'cantidad' => 'required|integer|min:1',
            'fecha_caducidad' => 'nullable|date',
            'motivo_merma' => 'required_if:tipo,merma|nullable|in:danado,caducado,extraviado',
            'observaciones' => 'nullable|string|max:500',
        ]);

        $rol = $request->user()?->rol;
        if ($data['tipo'] === 'entrada' && ! in_array($rol, ['administrador', 'almacenista'], true)) {
            return response()->json([
                'message' => 'El rol Cajero no tiene permiso para registrar entradas de almacén.',
            ], 403);
        }

        $movimiento = DB::transaction(function () use ($data, $request) {
            $producto = Producto::lockForUpdate()->findOrFail($data['producto_id']);
            $cantidad = $data['cantidad'];

            if ($data['tipo'] === 'entrada') {
                Lote::create([
                    'producto_id' => $producto->id,
                    'fecha_caducidad' => $data['fecha_caducidad'] ?? null,
                    'cantidad_inicial' => $cantidad,
                    'cantidad_disponible' => $cantidad,
                ]);

                $producto->increment('stock_actual', $cantidad);
            } else {
                if ($producto->stock_actual < $cantidad) {
                    throw ValidationException::withMessages([
                        'cantidad' => ["Stock insuficiente. Disponible: {$producto->stock_actual}"],
                    ]);
                }

                $restante = $cantidad;
                $lotes = Lote::where('producto_id', $producto->id)
                    ->where('cantidad_disponible', '>', 0)
                    ->orderByRaw('fecha_caducidad IS NULL, fecha_caducidad ASC')
                    ->orderBy('id', 'asc')
                    ->get();

                foreach ($lotes as $lote) {
                    if ($restante <= 0) {
                        break;
                    }
                    $descontar = min($lote->cantidad_disponible, $restante);
                    $lote->decrement('cantidad_disponible', $descontar);
                    $restante -= $descontar;
                }

                $producto->decrement('stock_actual', $cantidad);
            }

            return Movimiento::create([
                'producto_id' => $producto->id,
                'user_id' => $request->user()?->id,
                'tipo' => $data['tipo'],
                'motivo_merma' => $data['tipo'] === 'merma' ? ($data['motivo_merma'] ?? null) : null,
                'cantidad' => $cantidad,
                'observaciones' => $data['observaciones'] ?? null,
            ]);
        });

        return response()->json($movimiento->load(['producto', 'usuario']), 201);
    }
}
