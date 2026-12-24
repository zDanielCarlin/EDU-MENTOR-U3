@extends('layouts.guest')
@section('title','Crear cuenta')
@section('content')
 <span class="eyebrow">COMIENZA A APRENDER</span>
 <h2 class="auth-title">Crea tu cuenta</h2>
 <p class="auth-subtitle">Regístrate como estudiante y accede a tus cursos asignados.</p>
 <form method="POST" action="{{ route('register.store') }}" class="auth-form">@csrf
  <div class="form-grid two">
   <div><label for="nombres">Nombres</label><input id="nombres" class="field" name="nombres" value="{{ old('nombres') }}" placeholder="Tus nombres" required maxlength="100"></div>
   <div><label for="apellidos">Apellidos</label><input id="apellidos" class="field" name="apellidos" value="{{ old('apellidos') }}" placeholder="Tus apellidos" required maxlength="100"></div>
  </div>
  <label for="correo">Correo electrónico</label><input id="correo" class="field" name="correo" type="email" autocomplete="username" value="{{ old('correo') }}" placeholder="tu.correo@universidad.edu.pe" required>
  <label for="password">Contraseña <small>(mínimo 10 caracteres, letras y números)</small></label><div class="password-wrap"><input id="password" class="field" name="password" type="password" autocomplete="new-password" required><button type="button" data-toggle-password="password" aria-label="Mostrar contraseña">◉</button></div>
  <label for="password_confirmation">Confirmar contraseña</label><input id="password_confirmation" class="field" name="password_confirmation" type="password" autocomplete="new-password" required>
  <button type="submit" class="btn btn-primary btn-block">Crear cuenta de estudiante <span>↗</span></button>
 </form>
 <p class="auth-switch">¿Ya tienes una cuenta? <a href="{{ route('login') }}">Iniciar sesión</a></p>
@endsection
