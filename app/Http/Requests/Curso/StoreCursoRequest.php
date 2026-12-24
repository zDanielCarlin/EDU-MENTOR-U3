<?php

declare(strict_types=1);

namespace App\Http\Requests\Curso;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCursoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->rol === 'docente';
    }

    public function rules(): array
    {
        return [
            'codigo' => ['required', 'string', 'max:30', 'alpha_dash', 'unique:cursos,codigo'],
            'nombre' => ['required', 'string', 'max:160'],
            'descripcion' => ['nullable', 'string', 'max:4000'],
            'estado' => ['required', Rule::in(['activo', 'archivado'])],
        ];
    }

    public function messages(): array
    {
        return [
            'codigo.required' => 'Ingresa un código para el curso.',
            'codigo.alpha_dash' => 'El código solo admite letras, números, guiones y guiones bajos.',
            'codigo.unique' => 'Ya existe un curso registrado con ese código.',
            'nombre.required' => 'Ingresa el nombre del curso.',
            'estado.in' => 'Selecciona un estado válido (activo o archivado).',
        ];
    }
}
