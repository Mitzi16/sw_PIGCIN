<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ArticleType extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'institution_id',
        'created_by', // 👈 Agregado para la auditoría
    ];

    // Relación con la institución a la que pertenece
    public function institution()
    {
        return $this->belongsTo(Institution::class);
    }

    // 👇 Nueva relación: Un tipo de artículo es creado por un usuario
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function rubrics()
    {
        return $this->hasMany(Rubric::class);
    }

    public function articles()
    {
        return $this->hasMany(Article::class);
    }

    protected static function booted()
    {
        static::deleting(function ($articleType) {
            foreach ($articleType->rubrics as $rubric) {
                $rubric->items()->each(function ($item) {
                    $item->answers()->delete();
                    $item->delete();
                });
                $rubric->delete();
            }
        });
    }
    public function calls()
    {
        // Asumiendo que tienes una tabla pivote 'article_type_call' o similar
        return $this->belongsToMany(Call::class, 'article_type_call');
    }
}
