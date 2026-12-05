<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AbonoCredito extends Model
{
    use HasFactory;

    protected $table = 'abono_creditos';

    protected $fillable = [
        'cliente_credito_id',
        'user_id',
        'monto',
        'nota',
    ];

    protected $casts = [
        'monto' => 'decimal:2',
    ];

    public function cliente()
    {
        return $this->belongsTo(ClienteCredito::class, 'cliente_credito_id');
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
