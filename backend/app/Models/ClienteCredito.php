<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClienteCredito extends Model
{
    use HasFactory;

    protected $table = 'cliente_creditos';

    protected $fillable = [
        'nombre_cliente',
        'telefono',
        'direccion',
        'saldo_pendiente',
    ];

    protected $casts = [
        'saldo_pendiente' => 'decimal:2',
    ];

    public function abonos()
    {
        return $this->hasMany(AbonoCredito::class, 'cliente_credito_id')->latest();
    }
}
