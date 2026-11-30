<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invitation extends Model
{
    protected $fillable = [
        'token', 'role_id', 'institution_id', 'call_id', 'expires_at', 'used_at'
    ];

    public function role() { return $this->belongsTo(\Spatie\Permission\Models\Role::class); }
    public function institution() { return $this->belongsTo(Institution::class); }
    public function call() { return $this->belongsTo(Call::class); }

    public function creator() { return $this->belongsTo(User::class, 'user_id'); }
}
