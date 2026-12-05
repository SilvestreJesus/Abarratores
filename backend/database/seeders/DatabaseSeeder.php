<?php

namespace Database\Seeders;

use App\Models\ClienteCredito;
use App\Models\Lote;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@izaguirre.com'],
            [
                'name' => 'Administrador Izaguirre',
                'rol' => 'administrador',
                'password' => Hash::make('admin1234'),
            ]
        );

        User::updateOrCreate(
            ['email' => 'cajero@izaguirre.com'],
            [
                'name' => 'Cajero Mostrador',
                'rol' => 'cajero',
                'password' => Hash::make('cajero1234'),
            ]
        );

        User::updateOrCreate(
            ['email' => 'almacen@izaguirre.com'],
            [
                'name' => 'Encargado Almacén',
                'rol' => 'almacenista',
                'password' => Hash::make('almacen1234'),
            ]
        );

        $productos = [
            [
                'nombre' => 'Leche Entera 1L',
                'categoria' => 'Lácteos',
                'ubicacion' => 'Refrigerador 1',
                'precio' => 26.50,
                'stock_actual' => 18,
                'stock_minimo' => 10,
                'proveedor' => 'Lala',
                'caducidad' => now()->addDays(5)->toDateString(),
            ],
            [
                'nombre' => 'Arroz Blanco 1kg',
                'categoria' => 'Granos y Semillas',
                'ubicacion' => 'Pasillo A - Estante 2',
                'precio' => 24.00,
                'stock_actual' => 4,
                'stock_minimo' => 8,
                'proveedor' => 'Verde Valle',
                'caducidad' => now()->addMonths(8)->toDateString(),
            ],
            [
                'nombre' => 'Refresco Cola 600ml',
                'categoria' => 'Bebidas',
                'ubicacion' => 'Refrigerador 2',
                'precio' => 19.00,
                'stock_actual' => 30,
                'stock_minimo' => 12,
                'proveedor' => 'Coca-Cola',
                'caducidad' => now()->addMonths(4)->toDateString(),
            ],
            [
                'nombre' => 'Cloro Blanqueador 1L',
                'categoria' => 'Limpieza',
                'ubicacion' => 'Pasillo C - Estante 1',
                'precio' => 16.50,
                'stock_actual' => 12,
                'stock_minimo' => 5,
                'proveedor' => 'Cloralex',
                'caducidad' => null,
            ],
        ];

        foreach ($productos as $item) {
            $caducidad = $item['caducidad'];
            unset($item['caducidad']);

            $producto = Producto::firstOrCreate(
                ['nombre' => $item['nombre']],
                $item
            );

            if ($producto->lotes()->count() === 0) {
                Lote::create([
                    'producto_id' => $producto->id,
                    'fecha_caducidad' => $caducidad,
                    'cantidad_inicial' => $producto->stock_actual,
                    'cantidad_disponible' => $producto->stock_actual,
                ]);
            }
        }

        ClienteCredito::firstOrCreate(
            ['nombre_cliente' => 'María Elena Torres'],
            [
                'telefono' => '4811234567',
                'direccion' => 'Calle Hidalgo #12',
                'saldo_pendiente' => 145.50,
            ]
        );
    }
}
