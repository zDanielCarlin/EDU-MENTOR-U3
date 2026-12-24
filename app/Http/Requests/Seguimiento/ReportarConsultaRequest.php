<?php

declare(strict_types=1);

namespace App\Http\Requests\Seguimiento;

use App\Http\Controllers\SeguimientoController;
use App\Models\Consulta;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReportarConsultaRequest extends FormRequest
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
            'motivo' => ['required', 'string', Rule::in(array_keys(SeguimientoController::MOTIVOS))],
            'detalle' => ['nullable', 'string', 'max:1500'],
        ];
    }

    public function messages(): array
    {
        return [
            'motivo.*' => 'Selecciona el motivo del reporte.',
            'detalle.*' => 'El detalle debe tener como máximo 1500 caracteres.',
        ];
    }
}
