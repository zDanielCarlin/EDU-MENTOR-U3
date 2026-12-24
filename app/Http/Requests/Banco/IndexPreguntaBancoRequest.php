<?php

declare(strict_types=1);

namespace App\Http\Requests\Banco;

use App\Models\Curso;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexPreguntaBancoRequest extends FormRequest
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
            'buscar' => ['nullable', 'string', 'max:120'],
            'estado' => ['nullable', Rule::in(['activa', 'archivada', 'todas'])],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'buscar.string' => 'Escribe un texto para buscar.',
            'buscar.max' => 'La búsqueda admite hasta 120 caracteres.',
            'estado.in' => 'Selecciona preguntas activas, archivadas o todas.',
            'page.integer' => 'El número de página debe ser entero.',
            'page.min' => 'La primera página es la 1.',
        ];
    }
}
