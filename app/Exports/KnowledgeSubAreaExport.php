<?php

namespace App\Exports;

use App\Models\KnowledgeArea;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class KnowledgeSubAreaExport implements FromQuery, WithHeadings, WithMapping
{
    protected $institutionId;

    public function __construct($institutionId = null)
    {
        $this->institutionId = $institutionId;
    }

    public function query()
    {
        $query = KnowledgeArea::query()->whereNotNull('parent_id'); // Solo subáreas
        if ($this->institutionId) {
            $query->where('institution_id', $this->institutionId);
        }
        return $query;
    }

    public function headings(): array
    {
        return ['ID', 'Nombre', 'Descripción', 'Programa Padre'];
    }

    public function map($row): array
    {
        return [
            $row->id,
            $row->name,
            $row->description,
            $row->parent ? $row->parent->name : 'Sin asignar',
        ];
    }
}