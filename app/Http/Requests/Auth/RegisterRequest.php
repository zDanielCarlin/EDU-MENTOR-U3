<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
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
            'nombres' => ['required', 'string', 'max:100'],
            'apellidos' => ['required', 'string', 'max:100'],
            'correo' => ['required', 'email', 'max:190', 'unique:usuarios,correo'],
            'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()],
        ];
    }

    public function messages(): array
    {
        return [
            'nombres.required' => 'Ingresa tus nombres.',
            'apellidos.required' => 'Ingresa tus apellidos.',
            'correo.required' => 'Ingresa tu correo electrónico.',
            'correo.email' => 'El correo electrónico no tiene un formato válido.',
            'correo.unique' => 'Ya existe una cuenta registrada con ese correo.',
            'password.required' => 'Crea una contraseña segura.',
            'password.confirmed' => 'La confirmación de contraseña no coincide.',
        ];
    }
}
