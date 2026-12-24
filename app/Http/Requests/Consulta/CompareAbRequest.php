<?php

declare(strict_types=1);

namespace App\Http\Requests\Consulta;

use App\Models\Curso;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CompareAbRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Curso|null $curso */
        $curso = $this->route('curso');

        return $curso !== null && $this->user()?->can('accessLaboratorioAb', $curso);
    }

    public function rules(): array
    {
        return [
            'pregunta' => ['required', 'string', 'min:10', 'max:1500'],
            'pregunta_banco_id' => ['nullable', 'integer', 'exists:preguntas_banco,id'],
            'modo' => ['nullable', Rule::in(['completo', 'solo_recuperacion'])],
        ];
    }

    public function messages(): array
    {
        return [
            'pregunta.required' => 'Ingresa una pregunta para ejecutar el comparador A/B.',
            'pregunta.min' => 'La pregunta debe tener al menos 10 caracteres.',
            'pregunta.max' => 'La pregunta admite hasta 1500 caracteres.',
            'modo.in' => 'Selecciona un modo de ejecución válido.',
        ];
    }
}
