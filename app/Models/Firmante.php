<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Firmante extends Model
{
    protected $fillable = [
        'documento_id',
        'nombre',
        'email',
        'rol',
        'orden',
        'recipient_id',
        'estado',
        'firmado_at',
    ];

    protected $casts = [
        'firmado_at' => 'datetime',
    ];

    // Un firmante pertenece a un documento
    public function documento(): BelongsTo
    {
        return $this->belongsTo(Documento::class);
    }
}
