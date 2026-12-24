<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>@yield('code', 'Error') · EduMentor RAG</title>
  <link rel="stylesheet" href="{{ asset('assets/app.css') }}">
</head>
<body class="error-body">
  <main class="error-card" role="main">
    <span class="error-code">@yield('code', '500')</span>
    <h1>@yield('heading', 'Ocurrió un inconveniente')</h1>
    <p>@yield('message', 'No se pudo completar tu solicitud en este momento.')</p>
    <div class="error-actions">
      <a class="btn btn-primary" href="{{ auth()->check() ? route('dashboard') : route('login') }}">
        {{ auth()->check() ? 'Ir al panel principal' : 'Volver al inicio de sesión' }}
      </a>
      <button type="button" class="btn btn-outline" onclick="history.back()">← Regresar</button>
    </div>
    <small class="error-foot">EduMentor RAG · Plataforma académica</small>
  </main>
</body>
</html>
