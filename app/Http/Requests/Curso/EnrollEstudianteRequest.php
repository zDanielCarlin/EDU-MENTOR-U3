<?php

declare(strict_types=1);

namespace App\Http\Requests\Curso;

use App\Models\Curso;
use Illuminate\Foundation\Http\FormRequest;

class EnrollEstudianteRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Curso|null $curso */
        $curso = $this->route('curso');

        return $curso !== null && $this->user()?->can('manageEnrollments', $curso);
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('correo') && is_string($this->correo)) {
            $this->merge(['correo' => mb_strtolower(trim($this->correo))]);
        }
    }

    public function rules(): array
    {
        return [
            'correo' => ['required_without:correos', 'nullable', 'email', 'exists:usuarios,correo'],
            'correos' => ['required_without:correo', 'nullable', 'string', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'correo.required_without' => 'Ingresa el correo del estudiante o una lista de correos.',
            'correo.email' => 'Ingresa un correo electrónico válido.',
            'correo.exists' => 'No existe ninguna cuenta registrada con ese correo.',
            'correos.required_without' => 'Ingresa al menos un correo de estudiante.',
        ];
    }
}
