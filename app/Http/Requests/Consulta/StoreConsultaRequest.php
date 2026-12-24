<?php

declare(strict_types=1);

namespace App\Http\Requests\Consulta;

use Illuminate\Foundation\Http\FormRequest;

class StoreConsultaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'curso_id' => ['required', 'integer', 'exists:cursos,id'],
            'pregunta' => ['required', 'string', 'min:10', 'max:1500'],
        ];
    }

    public function messages(): array
    {
        return [
            'curso_id.required' => 'Selecciona un curso antes de consultar.',
            'curso_id.exists' => 'El curso seleccionado no existe.',
            'pregunta.required' => 'Escribe tu pregunta académica.',
            'pregunta.min' => 'La pregunta debe tener al menos 10 caracteres.',
            'pregunta.max' => 'La pregunta admite hasta 1500 caracteres.',
        ];
    }
}
