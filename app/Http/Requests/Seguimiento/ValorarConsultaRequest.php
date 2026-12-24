<?php

declare(strict_types=1);

namespace App\Http\Requests\Seguimiento;

use App\Http\Controllers\SeguimientoController;
use App\Models\Consulta;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ValorarConsultaRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Consulta|null $consulta */
        $consulta = $this->route('consulta');

        return $consulta !== null && $this->user()?->can('feedback', $consulta);
    }

    public function rules(): array
    {
        return [
            'utilidad' => ['required', 'string', Rule::in(array_keys(SeguimientoController::UTILIDADES))],
            'comentario' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'utilidad.*' => 'Selecciona una opción de utilidad válida.',
            'comentario.*' => 'El comentario debe tener como máximo 500 caracteres.',
        ];
    }
}
