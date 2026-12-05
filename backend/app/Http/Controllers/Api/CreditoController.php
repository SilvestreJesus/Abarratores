<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AbonoCredito;
use App\Models\ClienteCredito;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreditoController extends Controller
{
    public function index()
    {
        return response()->json(
            ClienteCredito::with('abonos')->orderBy('nombre_cliente')->get()
        );
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nombre_cliente' => 'required|string|max:150',
            'telefono' => 'nullable|string|max:30',
            'direccion' => 'nullable|string|max:255',
            'saldo_pendiente' => 'required|numeric|min:0',
        ]);

        $cliente = ClienteCredito::create($data);

        return response()->json($cliente, 201);
    }

    public function agregarCargo(Request $request, ClienteCredito $cliente)
    {
        $data = $request->validate([
            'monto' => 'required|numeric|min:0.01',
        ]);

        $cliente->increment('saldo_pendiente', $data['monto']);

        return response()->json($cliente->fresh('abonos'));
    }

    public function registrarAbono(Request $request, ClienteCredito $cliente)
    {
        $data = $request->validate([
            'monto' => 'required|numeric|min:0.01',
            'nota' => 'nullable|string|max:255',
        ]);

        if ($data['monto'] > $cliente->saldo_pendiente) {
            throw ValidationException::withMessages([
                'monto' => ["El abono excede el saldo pendiente ({$cliente->saldo_pendiente})."],
            ]);
        }

        $abono = DB::transaction(function () use ($data, $cliente, $request) {
            $abono = AbonoCredito::create([
                'cliente_credito_id' => $cliente->id,
                'user_id' => $request->user()?->id,
                'monto' => $data['monto'],
                'nota' => $data['nota'] ?? null,
            ]);

            $cliente->decrement('saldo_pendiente', $data['monto']);

            return $abono;
        });

        return response()->json([
            'abono' => $abono,
            'cliente' => $cliente->fresh('abonos'),
        ], 201);
    }
}
