<?php

declare(strict_types=1);

namespace App\Http\Requests\Banco;

use App\Models\Curso;
use Illuminate\Foundation\Http\FormRequest;

class ImportPreguntaBancoRequest extends FormRequest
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
            'archivo' => ['required', 'file', 'max:2048', 'extensions:json,csv,txt'],
        ];
    }

    public function messages(): array
    {
        return [
            'archivo.required' => 'Selecciona un archivo JSON o CSV con preguntas.',
            'archivo.max' => 'El archivo no debe superar los 2 MB.',
            'archivo.extensions' => 'Usa un archivo .json o .csv.',
        ];
    }
}
