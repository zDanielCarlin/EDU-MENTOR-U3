<?php

declare(strict_types=1);

namespace App\Http\Requests\Material;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMaterialRequest extends FormRequest
{
    public const TIPOS = ['separata', 'diapositivas', 'apuntes', 'guia', 'articulo', 'reglamento', 'otro'];
    public const ESTADOS = ['borrador', 'publicado', 'archivado'];

    public function authorize(): bool
    {
        return $this->user()?->rol === 'docente';
    }

    public function rules(): array
    {
        return [
            'curso_id' => ['required', 'integer', 'exists:cursos,id'],
            'titulo' => ['required', 'string', 'max:200'],
            'descripcion' => ['nullable', 'string', 'max:4000'],
            'tipo' => ['required', Rule::in(self::TIPOS)],
            'unidad' => ['nullable', 'string', 'max:100'],
            'tema' => ['nullable', 'string', 'max:150'],
            'estado' => ['required', Rule::in(self::ESTADOS)],
        ];
    }

    public function messages(): array
    {
        return [
            'curso_id.required' => 'Selecciona el curso al que pertenece el material.',
            'curso_id.exists' => 'El curso seleccionado no existe.',
            'titulo.required' => 'Ingresa el título del material.',
            'tipo.in' => 'Selecciona un tipo de material válido.',
            'estado.in' => 'Selecciona un estado válido.',
        ];
    }
}
