<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AbonoCredito;
use App\Models\ClienteCredito;
use App\Models\Movimiento;
use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReporteController extends Controller
{
    public function resumen(Request $request)
    {
        $fecha = $request->string('fecha', now()->toDateString());

        $totalProductos = Producto::count();
        $valorInventario = Producto::sum(DB::raw('precio * stock_actual'));
        $productosBajoStock = Producto::whereColumn('stock_actual', '<=', 'stock_minimo')->count();
        $carteraCreditos = ClienteCredito::sum('saldo_pendiente');

        $movimientosDia = Movimiento::with('producto:id,nombre,precio')
            ->whereDate('created_at', $fecha)
            ->get();

        $unidadesEntradas = $movimientosDia->where('tipo', 'entrada')->sum('cantidad');
        $unidadesSalidas = $movimientosDia->where('tipo', 'salida')->sum('cantidad');
        $unidadesMermas = $movimientosDia->where('tipo', 'merma')->sum('cantidad');

        $montoVentasDia = $movimientosDia->where('tipo', 'salida')->sum(function ($m) {
            return $m->cantidad * (float) ($m->producto?->precio ?? 0);
        });

        $montoMermasDia = $movimientosDia->where('tipo', 'merma')->sum(function ($m) {
            return $m->cantidad * (float) ($m->producto?->precio ?? 0);
        });

        $abonosCobradosDia = AbonoCredito::whereDate('created_at', $fecha)->sum('monto');

        $proveedores = Producto::select(
            DB::raw("COALESCE(NULLIF(proveedor, ''), 'Sin proveedor') as proveedor"),
            DB::raw('COUNT(*) as total_productos'),
            DB::raw('SUM(stock_actual) as total_unidades'),
            DB::raw('SUM(precio * stock_actual) as valor_stock')
        )
            ->groupBy('proveedor')
            ->orderByDesc('valor_stock')
            ->get();

        return response()->json([
            'fecha' => (string) $fecha,
            'total_productos' => $totalProductos,
            'valor_inventario' => round((float) $valorInventario, 2),
            'productos_bajo_stock' => $productosBajoStock,
            'cartera_creditos_pendiente' => round((float) $carteraCreditos, 2),
            'corte_caja' => [
                'unidades_entradas' => (int) $unidadesEntradas,
                'unidades_salidas' => (int) $unidadesSalidas,
                'unidades_mermas' => (int) $unidadesMermas,
                'ventas_estimadas_mxn' => round((float) $montoVentasDia, 2),
                'mermas_estimadas_mxn' => round((float) $montoMermasDia, 2),
                'abonos_cobrados_mxn' => round((float) $abonosCobradosDia, 2),
                'ingreso_neto_caja_mxn' => round((float) ($montoVentasDia + $abonosCobradosDia), 2),
            ],
            'proveedores' => $proveedores,
        ]);
    }
}
