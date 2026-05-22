<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Documento extends Model
{
    protected $fillable = [
        'user_id',
        'titulo',
        'archivo_path',
        'envelope_id',
        'proveedor',
        'estado',
    ];

    // Un documento pertenece a un usuario
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Un documento tiene muchos firmantes
    public function firmantes(): HasMany
    {
        return $this->hasMany(Firmante::class);
    }

    // Firmantes ordenados por el campo 'orden'
    public function firmantesOrdenados(): HasMany
    {
        return $this->hasMany(Firmante::class)->orderBy('orden');
    }
}
