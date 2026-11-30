<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo; // 👈 Importación necesaria

class Call extends Model
{
    use HasFactory;

    protected $table = 'calls';

    protected $fillable = [
        'title',
        'description',
        'start_date',
        'end_date',
        'url',
        'status',
        'institution_id',
        'pdf_path',
        'user_id', // 👈 Asegúrate de tener este campo si usas la relación user()

        // Nuevos campos
        'publication_start',
        'publication_end',
        'registration_start',
        'registration_end',
        'application_start',
        'application_end',
        'evaluation_start',
        'evaluation_end',
        'results_start',
        'results_end',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'publication_start' => 'date',
        'publication_end' => 'date',
        'registration_start' => 'date',
        'registration_end' => 'date',
        'application_start' => 'date',
        'application_end' => 'date',
        'evaluation_start' => 'date',
        'evaluation_end' => 'date',
        'results_start' => 'date',
        'results_end' => 'date',
    ];

    public function articles()
    {
        return $this->hasMany(Article::class);
    }

    public function institution()
    {
        return $this->belongsTo(Institution::class);
    }

    /**
     * Relación para el creador o responsable de la convocatoria.
     * (Esta es la que faltaba y causaba el error)
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function files()
    {
        return $this->morphMany(File::class, 'fileable');
    }

    public function users()
    {
        return $this->belongsToMany(User::class)
            ->withPivot('status') 
            ->withTimestamps();
    }

    /**
     * Relación con los Tipos de Artículo asignados a esta convocatoria.
     */
    public function articleTypes(): BelongsToMany
    {
        return $this->belongsToMany(ArticleType::class, 'article_type_call');
    }

    /**
     * Relación con las Áreas/Programas asignados a esta convocatoria.
     */
    public function knowledgeAreas(): BelongsToMany
    {
        return $this->belongsToMany(KnowledgeArea::class, 'call_knowledge_area');
    }

    public function transform()
    {
        $pdf = $this->files->first(function ($file) {
            return str_contains($file->mime_type, 'pdf');
        });

        $image = $this->files->first(function ($file) {
            return str_contains($file->mime_type, 'image');
        });

        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'start_date' => $this->start_date ? \Carbon\Carbon::parse($this->start_date)->format('Y-m-d') : null,
            'end_date' => $this->end_date ? \Carbon\Carbon::parse($this->end_date)->format('Y-m-d') : null,
            'status' => $this->status,
            'url' => $this->url,
            'type' => 'CONVOCATORIA',

            'file' => $pdf ? [
                'id' => $pdf->id,
                'name' => $pdf->name,
                'path' => $pdf->path,
                'size' => $pdf->size,
            ] : null,

            'image' => $image ? [
                'id' => $image->id,
                'name' => $image->name,
                'path' => $image->path,
            ] : null,
        ];
    }
}