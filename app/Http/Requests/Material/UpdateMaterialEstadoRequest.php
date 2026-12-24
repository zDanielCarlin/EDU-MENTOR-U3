<?php

declare(strict_types=1);

namespace App\Http\Requests\Material;

use App\Models\Material;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMaterialEstadoRequest extends FormRequest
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
            'estado' => ['required', 'string', Rule::in(StoreMaterialRequest::ESTADOS)],
        ];
    }

    public function messages(): array
    {
        return [
            'estado.*' => 'Selecciona un estado válido (borrador, publicado o archivado).',
        ];
    }
}
