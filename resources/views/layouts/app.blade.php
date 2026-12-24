<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'Panel') · EduMentor RAG</title>
  <link rel="stylesheet" href="{{ asset('assets/app.css') }}">
  <script defer src="{{ asset('assets/app.js') }}"></script>
</head>
<body class="app-body">
  <div class="app-shell">
    <aside class="sidebar" id="sidebar">
      <a class="brand" href="{{ route('dashboard') }}">
        <span class="brand-mark">✦</span>
        <span><strong>EduMentor</strong><small>RAG / Campus</small></span>
      </a>
      <div class="side-label">ESPACIO DE TRABAJO</div>
      <nav class="side-nav" aria-label="Navegación principal">
        <a class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><span class="nav-icon">◫</span> Resumen</a>
        <a class="nav-item {{ request()->routeIs('cursos.*', 'banco.*', 'seguimiento.*', 'laboratorio.*') ? 'active' : '' }}" href="{{ route('cursos.index') }}"><span class="nav-icon">▤</span> Cursos</a>
        <a class="nav-item {{ request()->routeIs('materiales.*', 'documentos.*') ? 'active' : '' }}" href="{{ route('materiales.index') }}"><span class="nav-icon">▧</span> Materiales</a>
        <a class="nav-item {{ request()->routeIs('consultas.*') ? 'active' : '' }}" href="{{ route('consultas.index') }}"><span class="nav-icon">✧</span> Consultar con IA</a>
        @if(auth()->user()->rol === 'docente')
          <div class="side-label" style="margin-top:16px">HERRAMIENTAS DOCENTES</div>
          <a class="nav-item {{ request()->routeIs('ia.*') ? 'active' : '' }}" href="{{ route('ia.diagnostico') }}"><span class="nav-icon">⚡</span> Diagnóstico IA</a>
        @endif
        <a class="nav-item {{ request()->routeIs('perfil.*') ? 'active' : '' }}" href="{{ route('perfil.show') }}"><span class="nav-icon">◎</span> Mi perfil</a>
      </nav>
      <div class="sidebar-spacer"></div>
      <div class="side-bottom">
        <div class="version-chip"><span class="signal"></span> Unidad III · MVC + RAG</div>
        <p>Tu conocimiento, respaldado por fuentes verificables.</p>
      </div>
    </aside>
    <div class="main-column">
      <header class="topbar">
        <button class="icon-button menu-toggle" type="button" aria-label="Abrir menú" data-menu-toggle>☰</button>
        <div class="breadcrumb">
          <span>Plataforma académica</span>
          <span class="crumb-sep">/</span>
          <strong>@yield('title', 'Panel')</strong>
        </div>
        <div class="topbar-right">
          <span class="role-badge">{{ auth()->user()->rol === 'docente' ? 'DOCENTE' : 'ESTUDIANTE' }}</span>
          <a class="user-pill" href="{{ route('perfil.show') }}" title="Administrar mi perfil">
            <span class="avatar">{{ mb_strtoupper(mb_substr(auth()->user()->nombres, 0, 1)) }}</span>
            <span>{{ auth()->user()->nombres }}</span>
          </a>
          <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button class="logout-btn" title="Cerrar sesión" aria-label="Cerrar sesión">↪</button>
          </form>
        </div>
      </header>
      <main class="content">
        @if(session('success'))
          <div class="alert alert-success" role="status">
            <strong>✓</strong> {{ session('success') }}
            <button type="button" data-dismiss aria-label="Cerrar">×</button>
          </div>
        @endif
        @if($errors->any())
          <div class="alert alert-error" role="alert">
            <strong>!</strong>
            <div>@foreach($errors->all() as $err)<div>{{ $err }}</div>@endforeach</div>
            <button type="button" data-dismiss aria-label="Cerrar">×</button>
          </div>
        @endif
        @yield('content')
      </main>
      <footer class="page-footer">
        <span>© {{ date('Y') }} EduMentor RAG · Universidad Nacional del Santa</span>
        <span>Laravel MVC · Policies · MySQL · BM25 + IA con fuentes</span>
      </footer>
    </div>
  </div>
</body>
</html>
