<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Speaker extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'type',
        'topic_name',
        'hours',
        'full_name',
        'specialty',
        'institution_provenance',
        'call_id',
    ];

    protected $casts = [
        'hours' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function call()
    {
        return $this->belongsTo(Call::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return $this->type === 'workshop' ? 'Tallerista' : 'Conferencista';
    }
}