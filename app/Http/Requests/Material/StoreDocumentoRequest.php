<?php

declare(strict_types=1);

namespace App\Http\Requests\Material;

use App\Models\Material;
use Illuminate\Foundation\Http\FormRequest;

class StoreDocumentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Material|null $material */
        $material = $this->route('material');

        return $material !== null && $this->user()?->can('uploadDocument', $material);
    }

    public function rules(): array
    {
        return [
            'documento' => [
                'required',
                'file',
                'max:5120',
                'extensions:txt,md,pdf',
                'mimetypes:text/plain,text/markdown,application/pdf,application/octet-stream',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'documento.required' => 'Selecciona un archivo para subir.',
            'documento.file' => 'El documento debe ser un archivo válido.',
            'documento.max' => 'El archivo no puede superar los 5 MB.',
            'documento.extensions' => 'Solo se admiten documentos PDF, TXT o Markdown (.md).',
            'documento.mimetypes' => 'El tipo de archivo no corresponde a PDF, TXT o Markdown.',
        ];
    }
}
