@extends('layouts.guest')
@section('title','Iniciar sesión')
@section('content')
 <span class="eyebrow">BIENVENIDO DE VUELTA</span>
 <h2 class="auth-title">Inicia sesión</h2>
 <p class="auth-subtitle">Accede a tu espacio de aprendizaje, cursos y consultas.</p>
 <form method="POST" action="{{ route('login.store') }}" class="auth-form">@csrf
   <label for="correo">Correo electrónico</label>
   <input class="field" id="correo" name="correo" type="email" value="{{ old('correo') }}" placeholder="tu.correo@universidad.edu.pe" autocomplete="username" required autofocus>
   <label for="password">Contraseña</label>
   <div class="password-wrap"><input class="field" id="password" type="password" name="password" placeholder="Ingresa tu contraseña" autocomplete="current-password" required><button type="button" data-toggle-password="password" aria-label="Mostrar contraseña">◉</button></div>
   <button type="submit" class="btn btn-primary btn-block">Entrar a EduMentor <span>↗</span></button>
 </form>
 <p class="auth-switch">¿Aún no tienes una cuenta? <a href="{{ route('register') }}">Regístrate como estudiante</a></p>
 <div class="auth-note"><span>✧</span> Los docentes acceden con cuentas creadas por el administrador.</div>
@endsection
