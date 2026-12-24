<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function loginForm(): View
    {
        return view('auth.login');
    }

    public function registerForm(): View
    {
        return view('auth.register');
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // El registro público NUNCA permite autoasignarse el rol docente.
        $user = Usuario::create([
            'nombres' => $data['nombres'],
            'apellidos' => $data['apellidos'],
            'correo' => mb_strtolower($data['correo']),
            'password_hash' => Hash::make($data['password']),
            'rol' => 'estudiante',
            'estado' => 'activo',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')
            ->with('success', '¡Tu cuenta fue creada! Bienvenido a EduMentor.');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if (! Auth::attempt([
            'correo' => mb_strtolower($data['correo']),
            'password' => $data['password'],
            'estado' => 'activo',
        ])) {
            throw ValidationException::withMessages([
                'correo' => 'Credenciales incorrectas o cuenta inactiva.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'))
            ->with('success', 'Sesión iniciada correctamente.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('success', 'Has cerrado sesión.');
    }
}
