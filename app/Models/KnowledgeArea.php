<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KnowledgeArea extends Model
{
    use HasFactory;

    protected $table = 'knowledge_areas';

     protected $fillable = ['name', 'description', 'parent_id', 'institution_id', 'created_by']; // 

    public function parent()
    {
        return $this->belongsTo(KnowledgeArea::class, 'parent_id');
    }

    // programa -> children (áreas priorizadas)
    public function children()
    {
        return $this->hasMany(KnowledgeArea::class, 'parent_id');
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    // 👇 NUEVA RELACIÓN 👇
    public function institution()
    {
        return $this->belongsTo(Institution::class);
    }

     // 👇 Nueva relación: Un área fue creada por un usuario
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}