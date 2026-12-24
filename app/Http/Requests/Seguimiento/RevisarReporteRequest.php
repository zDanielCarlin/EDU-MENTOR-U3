<?php

declare(strict_types=1);

namespace App\Http\Requests\Seguimiento;

use App\Models\Curso;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RevisarReporteRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Curso|null $curso */
        $curso = $this->route('curso');

        return $curso !== null && $this->user()?->can('viewSeguimiento', $curso);
    }

    public function rules(): array
    {
        return [
            'estado' => ['required', 'string', Rule::in(['revisado', 'resuelto'])],
        ];
    }

    public function messages(): array
    {
        return [
            'estado.*' => 'Selecciona un estado válido para el reporte.',
        ];
    }
}
