<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Producto;
use Illuminate\Http\Request;

class ProductoController extends Controller
{
    public function index(Request $request)
    {
        $query = Producto::with(['lotes' => function ($q) {
            $q->where('cantidad_disponible', '>', 0)->orderBy('fecha_caducidad', 'asc');
        }]);

        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->where(function ($q) use ($search) {
                $q->where('nombre', 'like', "%{$search}%")
                  ->orWhere('categoria', 'like', "%{$search}%")
                  ->orWhere('proveedor', 'like', "%{$search}%");
            });
        }

        if ($request->boolean('bajo_stock')) {
            $query->whereColumn('stock_actual', '<=', 'stock_minimo');
        }

        return response()->json($query->orderBy('nombre')->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:150',
            'categoria' => 'required|string|max:100',
            'ubicacion' => 'nullable|string|max:100',
            'precio' => 'required|numeric|min:0',
            'stock_actual' => 'required|integer|min:0',
            'stock_minimo' => 'required|integer|min:0',
            'proveedor' => 'nullable|string|max:150',
        ]);

        $producto = Producto::create($data);

        return response()->json($producto, 201);
    }

    public function show(Producto $producto)
    {
        return response()->json($producto->load(['lotes', 'movimientos.usuario']));
    }

    public function update(Request $request, Producto $producto)
    {
        $data = $request->validate([
            'nombre' => 'sometimes|required|string|max:150',
            'categoria' => 'sometimes|required|string|max:100',
            'ubicacion' => 'nullable|string|max:100',
            'precio' => 'sometimes|required|numeric|min:0',
            'stock_actual' => 'sometimes|required|integer|min:0',
            'stock_minimo' => 'sometimes|required|integer|min:0',
            'proveedor' => 'nullable|string|max:150',
        ]);

        $producto->update($data);

        return response()->json($producto);
    }

    public function destroy(Producto $producto)
    {
        $producto->delete();

        return response()->json(['message' => 'Producto eliminado correctamente']);
    }
}
