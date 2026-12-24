<?php

declare(strict_types=1);

namespace App\Http\Requests\Material;

use App\Models\Material;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Material|null $material */
        $material = $this->route('material');

        return $material !== null && $this->user()?->can('update', $material);
    }

    public function rules(): array
    {
        return [
            'curso_id' => ['required', 'integer', 'exists:cursos,id'],
            'titulo' => ['required', 'string', 'max:200'],
            'descripcion' => ['nullable', 'string', 'max:4000'],
            'tipo' => ['required', Rule::in(StoreMaterialRequest::TIPOS)],
            'unidad' => ['nullable', 'string', 'max:100'],
            'tema' => ['nullable', 'string', 'max:150'],
            'estado' => ['required', Rule::in(StoreMaterialRequest::ESTADOS)],
        ];
    }

    public function messages(): array
    {
        return [
            'curso_id.required' => 'Selecciona el curso al que pertenece el material.',
            'titulo.required' => 'Ingresa el título del material.',
            'tipo.in' => 'Selecciona un tipo de material válido.',
            'estado.in' => 'Selecciona un estado válido.',
        ];
    }
}
