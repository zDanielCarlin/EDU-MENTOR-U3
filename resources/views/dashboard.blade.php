@extends('layouts.app')
@section('title', 'Resumen')
@section('content')
<section class="hero-card">
  <div class="hero-copy">
    <div class="hero-overline">TU CAMPUS DIGITAL · UNIDAD III</div>
    <h1>Hola, {{ $user->nombres }} <span class="wave">✦</span></h1>
    <p>Organiza lo que aprendes, consulta documentos autorizados y verifica cada respuesta con evidencia trazable.</p>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
      <a class="btn btn-light" href="{{ $user->rol === 'docente' ? route('cursos.create') : route('consultas.index') }}">
        {{ $user->rol === 'docente' ? '+ Crear curso' : '✧ Hacer una pregunta' }} <span>↗</span>
      </a>
      @if($user->rol === 'docente')
        <a class="btn btn-light-outline" href="{{ route('ia.diagnostico') }}">
          ⚡ Motor IA: {{ $aiStatus['configured'] ? $aiStatus['provider_label'] : 'Revisar' }}
        </a>
      @endif
    </div>
  </div>
  <div class="hero-art" aria-hidden="true">
    <div class="orbit orbit-1"></div>
    <div class="orbit orbit-2"></div>
    <div class="hero-orb">✦</div>
    <div class="floating-note note-1">✧ IA + FUENTES</div>
    <div class="floating-note note-2">▤ BM25 RAG</div>
  </div>
</section>

<div class="stats-grid">
  <a class="stat-card" href="{{ route('cursos.index') }}">
    <div class="stat-icon mint">▤</div>
    <div><p>Cursos {{ $user->rol === 'docente' ? 'creados' : 'inscritos' }}</p><strong>{{ $stats['cursos'] }}</strong></div>
    <span class="stat-arrow">↗</span>
  </a>
  <a class="stat-card" href="{{ route('materiales.index') }}">
    <div class="stat-icon lavender">▧</div>
    <div><p>Materiales publicados</p><strong>{{ $stats['materiales'] }}</strong></div>
    <span class="stat-arrow">↗</span>
  </a>
  <a class="stat-card" href="{{ route('consultas.index') }}">
    <div class="stat-icon blue">✧</div>
    <div><p>{{ $user->rol === 'docente' ? 'Consultas del espacio' : 'Mis consultas' }}</p><strong>{{ $stats['consultas'] }}</strong></div>
    <span class="stat-arrow">↗</span>
  </a>
  @if($user->rol === 'docente')
    <div class="stat-card">
      <div class="stat-icon peach">♧</div>
      <div>
        <p>Inscripciones activas</p>
        <strong>{{ $stats['estudiantes'] }}</strong>
        @if(($stats['reportes_pendientes'] ?? 0) > 0)
          <small class="muted" style="display:block;font-size:10px">{{ $stats['reportes_pendientes'] }} reporte(s) pendiente(s)</small>
        @endif
      </div>
      <span class="stat-arrow">↗</span>
    </div>
  @endif
</div>

<div class="section-heading">
  <div><span class="eyebrow">CONTINÚA APRENDIENDO</span><h2>Mis cursos</h2></div>
  <a class="text-link" href="{{ route('cursos.index') }}">Ver todos →</a>
</div>

@if($recientes->isEmpty())
  <div class="empty-state">
    <div class="empty-icon">▤</div>
    <h3>Tu espacio está listo</h3>
    <p>{{ $user->rol === 'docente' ? 'Crea tu primer curso para comenzar.' : 'Cuando un docente te inscriba en un curso, lo verás aquí.' }}</p>
  </div>
@else
  <div class="course-grid">
    @foreach($recientes as $curso)
      <a class="course-card" href="{{ route('cursos.show', $curso) }}">
        <div class="course-card-top">
          <span class="course-code">{{ $curso->codigo }}</span>
          <span class="pill {{ $curso->estado === 'activo' ? 'success' : 'neutral' }}">{{ ucfirst($curso->estado) }}</span>
        </div>
        <div class="course-icon">▤</div>
        <h3>{{ $curso->nombre }}</h3>
        <p>{{ \Illuminate\Support\Str::limit($curso->descripcion ?? 'Tu espacio para materiales académicos.', 93) }}</p>
        <div class="card-foot">
          <span>▧ {{ $curso->materiales_count }} materiales @if($user->rol === 'docente') · {{ $curso->preguntas_banco_count }} preg. @endif</span>
          <span>Explorar ↗</span>
        </div>
      </a>
    @endforeach
  </div>
@endif

<div class="bottom-banner">
  <span class="banner-ico">✧</span>
  <div>
    <strong>Aprendizaje con evidencia · {{ $aiStatus['provider_label'] }} ({{ $aiStatus['model'] }})</strong>
    <p>Las respuestas de IA se generan únicamente con fragmentos publicados del curso y se abstienen automáticamente si no existe evidencia.</p>
  </div>
  <a href="{{ route('consultas.index') }}" class="btn btn-outline">Ir al asistente →</a>
</div>
@endsection
