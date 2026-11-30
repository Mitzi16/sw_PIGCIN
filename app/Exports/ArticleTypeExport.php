<?php

namespace App\Exports;

use App\Models\ArticleType;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ArticleTypeExport implements FromQuery, WithHeadings, WithMapping
{
    protected $institutionId;

    public function __construct($institutionId = null)
    {
        $this->institutionId = $institutionId;
    }

    public function query()
    {
        $query = ArticleType::query();
        if ($this->institutionId) {
            $query->where('institution_id', $this->institutionId);
        }
        return $query;
    }

    public function headings(): array
    {
        return ['ID', 'Nombre del Tipo', 'Creado el'];
    }

    public function map($row): array
    {
        return [
            $row->id,
            $row->name,
            $row->created_at->format('d/m/Y H:i A'),
        ];
    }
}