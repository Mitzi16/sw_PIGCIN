<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // 1. Primero definimos las reglas base en una variable
        $rules = [
            'curp'              => 'required|string|max:18', // Lo agregué porque lo usas en tu Vue
            'name'              => 'required|string|max:255',
            'email'             => 'required|string|email|max:255|unique:users',
            'password'          => ['required', 'confirmed', Password::defaults()],
            'knowledge_area_id' => 'required|exists:knowledge_areas,id',
            'call_id'           => 'nullable|exists:calls,id',
        ];

        // 2. Evaluamos si viene de una invitación o no
        if ($this->has('invite_token') && $this->invite_token != null) {
            // Si hay invitación, permitimos que role e institution_id lleguen vacíos o con cualquier valor
            // porque el Controlador los va a forzar desde la base de datos.
            $rules['role'] = 'nullable|string';
            $rules['institution_id'] = 'nullable|exists:institutions,id';
        } else {
            // Registro normal (sin invitación): Validación estricta
            $rules['role'] = 'required|string|in:Postulante,Revisor,Editor,Moderador,Conferencista,Tallerista,Staff,Admin-Revista, Asistente y Finanzas';
            $rules['institution_id'] = 'required|exists:institutions,id';
        }

        // 3. Retornamos las reglas ya construidas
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