<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'curp'              => 'required|string|max:18',
            'name'              => 'required|string|max:255',
            'email'             => 'required|string|email|max:255', // 👈 AGREGADO: Regla para el email
            'password'          => ['required', 'confirmed', Password::defaults()],
            'knowledge_area_id' => 'required|exists:knowledge_areas,id',
            'call_id'           => 'nullable|exists:calls,id',
        ];

        if ($this->has('invite_token') && $this->invite_token != null) {
            $rules['role'] = 'nullable|string';
            $rules['institution_id'] = 'nullable|exists:institutions,id';
        } else {
            // ✅ CORREGIDO: Se eliminó el espacio después de "Admin-Revista,"
            $rules['role'] = 'required|string|in:Postulante,Revisor,Editor,Moderador,Conferencista,Tallerista,Staff,Admin-Revista,Asistente y Finanzas';
            $rules['institution_id'] = 'required|exists:institutions,id';
        }

        return $rules;
    }

    public function attributes(): array
    {
        return [
            'curp'              => 'CURP',
            'name'              => 'nombre',
            'email'             => 'correo electrónico',
            'password'          => 'contraseña',
            'knowledge_area_id' => 'área de conocimiento',
            'institution_id'    => 'institución',
            'role'              => 'rol'
        ];
    }
}