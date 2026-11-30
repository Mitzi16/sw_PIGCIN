<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreKnowledgeAreaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'        => 'required|unique:knowledge_areas|max:255',
            'description' => 'required|max:10000',
            
            // 👇 Aquí dejamos solo una regla para parent_id, y la hacemos nullable
            // para que funcione tanto si creas un Programa (sin padre) como una Subárea (con padre)
            'parent_id' => 'nullable|exists:knowledge_areas,id',
            
            'institution_id' => 'nullable|exists:institutions,id',
            'created_by' => 'nullable|exists:users,id',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'description' => 'Descripción',
            'parent_id' => 'Programa de Estudio' // 👈 Cambiado para que el error sea más claro
        ];
    }
}