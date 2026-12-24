<?php

declare(strict_types=1);

namespace App\Http\Requests\Banco;

use App\Models\Curso;
use Illuminate\Foundation\Http\FormRequest;

class StorePreguntaBancoRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Curso|null $curso */
        $curso = $this->route('curso');

        return $curso !== null && $this->user()?->can('manageBanco', $curso);
    }

    public function rules(): array
    {
        return [
            'enunciado' => ['required', 'string', 'min:10', 'max:1500'],
            'respuesta_referencia' => ['nullable', 'string', 'max:6000'],
            'curso_id' => ['missing'],
            'creado_por' => ['missing'],
            'estado' => ['missing'],
        ];
    }

    public function messages(): array
    {
        return [
            'enunciado.required' => 'Escribe una pregunta.',
            'enunciado.string' => 'El enunciado debe ser texto.',
            'enunciado.min' => 'La pregunta debe tener al menos 10 caracteres.',
            'enunciado.max' => 'La pregunta admite hasta 1500 caracteres.',
            'respuesta_referencia.string' => 'La respuesta de referencia debe ser texto.',
            'respuesta_referencia.max' => 'La respuesta de referencia admite hasta 6000 caracteres.',
            'missing' => 'El servidor asigna el curso, el autor y el estado.',
        ];
    }
}
