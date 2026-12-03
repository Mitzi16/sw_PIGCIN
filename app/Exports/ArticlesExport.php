<?php

namespace App\Exports;

use App\Models\Article;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ArticlesExport implements FromQuery, WithHeadings, WithMapping
{
    protected array $typeIds;

    protected array $filters;

    public function __construct(array $typeIds = [], array $filters = [])
    {
        $this->typeIds = $typeIds;
        $this->filters = $filters;
    }

    public function query()
    {
        $query = Article::query()->with([
            'postulant',
            'editor',
            'knowledgeArea.parent',
            'knowledgeArea',
            'articleStatus',
            'call',
            'paymentVoucher',
            'articleType'
        ]);

        if (!empty($this->typeIds)) {
            $query->whereIn('article_type_id', $this->typeIds);
        }

        // 👇 Filtro por rol (Admin: SOLO convocatorias asignadas)
        // Ya NO se filtra por institución.
        if (!empty($this->filters['call_ids'])) {
            $query->whereIn('call_id', $this->filters['call_ids']);
        } elseif (!empty($this->filters['call_id'])) {
            // Compatibilidad si en algún lado aún mandan 'call_id' singular
            $query->where('call_id', $this->filters['call_id']);
        }

        // ❌ Eliminado el filtro por institution_id:
        // if (!empty($this->filters['institution_id'])) {
        //     $query->whereHas('authors', function ($q) {
        //         $q->where('institution_id', $this->filters['institution_id']);
        //     });
        // }

        return $query;
    }

    public function headings(): array
    {
        return [
            'Folio',
            'Título',
            'Tipo de Artículo',
            'Programa de Estudio',
            'Área de Prioritaria',
            'Palabras clave',
            'Comentario',
            'Postulante',
            'Editor',
            'Estatus'
        ];
    }

    public function map($article): array
    {
        $program = null;
        if ($article->knowledgeArea) {
            $program = $article->knowledgeArea->parent
                ? $article->knowledgeArea->parent->name
                : $article->knowledgeArea->name;
        }

        return [
            $article->article_folio,
            $article->title,
            optional($article->articleType)->name ?? 'N/A',
            $program ?? 'N/A',
            optional($article->knowledgeArea)->name ?? 'N/A',
            is_array($article->key_works) ? implode(', ', $article->key_works) : $article->key_works,
            $article->comment,
            optional($article->postulant)->name ?? 'N/A',
            optional($article->editor)->name ?? 'N/A',
            optional($article->articleStatus)->name ?? 'N/A',
        ];
    }
}