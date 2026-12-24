<?php

declare(strict_types=1);

namespace App\Http\Requests\Curso;

use App\Models\Curso;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCursoRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Curso|null $curso */
        $curso = $this->route('curso');

        return $curso !== null && $this->user()?->can('update', $curso);
    }

    public function rules(): array
    {
        /** @var Curso $curso */
        $curso = $this->route('curso');

        return [
            'codigo' => ['required', 'string', 'max:30', 'alpha_dash', Rule::unique('cursos', 'codigo')->ignore($curso->id)],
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
            'codigo.unique' => 'Ya existe otro curso con ese código.',
            'nombre.required' => 'Ingresa el nombre del curso.',
            'estado.in' => 'Selecciona un estado válido (activo o archivado).',
        ];
    }
}
