@extends('layouts.app')
@section('title', 'Mi perfil')
@section('content')
<div class="page-heading">
  <div>
    <span class="eyebrow">CUENTA PERSONAL</span>
    <h1>Mi perfil y seguridad</h1>
    <p>Administra tus datos personales y actualiza tu contraseña de acceso.</p>
  </div>
  <span class="pill success">{{ strtoupper($user->rol) }} · {{ ucfirst($user->estado) }}</span>
</div>

<div class="two-panel">
  <section class="panel-card">
    <div class="form-header">
      <div class="section-mark">{{ mb_strtoupper(mb_substr($user->nombres, 0, 1)) }}</div>
      <div>
        <strong>Información personal</strong>
        <p>Correo registrado: {{ $user->correo }}</p>
      </div>
    </div>
    <form method="POST" action="{{ route('perfil.update') }}">
      @csrf
      @method('PUT')
      <label for="nombres">Nombres</label>
      <input id="nombres" class="field" name="nombres" value="{{ old('nombres', $user->nombres) }}" required maxlength="100">

      <label for="apellidos">Apellidos</label>
      <input id="apellidos" class="field" name="apellidos" value="{{ old('apellidos', $user->apellidos) }}" required maxlength="100">

      <label for="correo_ro">Correo electrónico <small>(asignado al registro)</small></label>
      <input id="correo_ro" class="field" value="{{ $user->correo }}" disabled>

      <div class="form-actions">
        <button class="btn btn-primary" type="submit">Guardar cambios</button>
      </div>
    </form>
  </section>

  <section class="panel-card">
    <div class="form-header">
      <div class="section-mark">⚿</div>
      <div>
        <strong>Actualizar contraseña</strong>
        <p>Mínimo 10 caracteres combinando letras y números.</p>
      </div>
    </div>
    <form method="POST" action="{{ route('perfil.password') }}">
      @csrf
      @method('PUT')
      <label for="current_password">Contraseña actual</label>
      <div class="password-wrap">
        <input id="current_password" class="field" type="password" name="current_password" autocomplete="current-password" required>
        <button type="button" data-toggle-password="current_password" aria-label="Mostrar contraseña">◉</button>
      </div>

      <label for="new_password">Nueva contraseña</label>
      <div class="password-wrap">
        <input id="new_password" class="field" type="password" name="password" autocomplete="new-password" minlength="10" required>
        <button type="button" data-toggle-password="new_password" aria-label="Mostrar contraseña">◉</button>
      </div>

      <label for="password_confirmation">Confirmar nueva contraseña</label>
      <input id="password_confirmation" class="field" type="password" name="password_confirmation" autocomplete="new-password" minlength="10" required>

      <div class="form-actions">
        <button class="btn btn-primary" type="submit">Cambiar contraseña</button>
      </div>
    </form>
  </section>
</div>
@endsection
