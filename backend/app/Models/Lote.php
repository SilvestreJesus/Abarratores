<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Lote extends Model
{
    use HasFactory;

    protected $fillable = [
        'producto_id',
        'fecha_caducidad',
        'cantidad_inicial',
        'cantidad_disponible',
    ];

    protected $casts = [
        'fecha_caducidad' => 'date',
        'cantidad_inicial' => 'integer',
        'cantidad_disponible' => 'integer',
    ];

    public function producto()
    {
        return $this->belongsTo(Producto::class);
    }
}
