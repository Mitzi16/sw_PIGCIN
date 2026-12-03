<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invitation extends Model
{
    protected $fillable = [
        'token',
        'role_ids',       // 👈 Ahora es plural
        'institution_id',
        'call_id',
        'user_id',        // 👈 Faltaba aquí
        'expires_at',
        'used_at'
    ];

    protected $casts = [
        'role_ids' => 'array', // 👈 Convierte el JSON de la BD a un array de PHP automáticamente
    ];

    // ❌ Eliminamos la relación role() porque ahora son múltiples roles

    public function institution()
    {
        return $this->belongsTo(Institution::class);
    }

    public function call()
    {
        return $this->belongsTo(Call::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}