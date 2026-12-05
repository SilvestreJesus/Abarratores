<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Producto extends Model
{
    use HasFactory;

    protected $fillable = [
        'nombre',
        'categoria',
        'ubicacion',
        'precio',
        'stock_actual',
        'stock_minimo',
        'proveedor',
    ];

    protected $casts = [
        'precio' => 'decimal:2',
        'stock_actual' => 'integer',
        'stock_minimo' => 'integer',
    ];

    public function lotes()
    {
        return $this->hasMany(Lote::class)->orderBy('fecha_caducidad', 'asc');
    }

    public function movimientos()
    {
        return $this->hasMany(Movimiento::class)->latest();
    }
}
