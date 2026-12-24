@extends('layouts.app')
@section('title', 'Seguimiento del curso')
@section('content')
<link rel="stylesheet" href="{{ asset('assets/seguimiento.css') }}">
<div class="seguimiento">
<a class="back-link" href="{{ route('cursos.show', $curso) }}">← Volver al curso</a>
<div class="page-heading">
    <div>
        <span class="eyebrow">SEGUIMIENTO DOCENTE · {{ $curso->codigo }}</span>
        <h1>{{ $curso->nombre }}</h1>
        <p>Actividad acumulada de estudiantes. Las consultas de prueba del docente se excluyen de los cálculos.</p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
        <a class="btn btn-outline" href="{{ route('seguimiento.export', $curso) }}">Exportar CSV ↓</a>
        <a class="btn btn-primary" href="{{ route('laboratorio.index', $curso) }}">⚗ Laboratorio A/B</a>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card"><span class="stat-icon mint" aria-hidden="true">?</span><div><p>Consultas</p><strong>{{ $estados->sum() }}</strong></div></div>
    <div class="stat-card"><span class="stat-icon blue" aria-hidden="true">✓</span><div><p>Respondidas</p><strong>{{ $estados->get('respondida', 0) }}</strong></div></div>
    <a class="stat-card" href="#valoraciones"><span class="stat-icon lavender" aria-hidden="true">☆</span><div><p>Valoraciones</p><strong>{{ $votos->sum() }}</strong></div></a>
    <a class="stat-card" href="#reportes"><span class="stat-icon peach" aria-hidden="true">!</span><div><p>Reportes pendientes</p><strong>{{ $conteos->get('pendiente', 0) }}</strong></div></a>
</div>

@if(isset($latencia) && $latencia['muestras'] > 0)
<div class="inline-stats" style="margin-bottom:20px">
    <span>◷ Latencia promedio: <strong>{{ number_format($latencia['promedio_ms']) }} ms</strong></span>
    <span>◈ Latencia mediana: <strong>{{ number_format($latencia['mediana_ms']) }} ms</strong></span>
    <span>▤ Mediciones registradas: <strong>{{ $latencia['muestras'] }}</strong></span>
</div>
@endif

<div class="two-panel">
    <section class="panel-card">
        <h2>Estado de las consultas</h2>
        @foreach(['respondida' => 'Respondidas', 'sin_evidencia' => 'Sin evidencia', 'error' => 'Con error', 'pendiente' => 'En proceso'] as $clave => $texto)
            <div class="version-row">
                <div><strong>{{ $texto }}</strong></div>
                <progress aria-label="{{ $texto }}" max="{{ max(1, $estados->sum()) }}" value="{{ $estados->get($clave, 0) }}"></progress>
                <b>{{ $estados->get($clave, 0) }}</b>
            </div>
        @endforeach
    </section>
    <section class="panel-card">
        <h2>Utilidad percibida</h2>
        @foreach($utilidades as $clave => $texto)
            <div class="version-row">
                <div><strong>{{ $texto }}</strong></div>
                <progress aria-label="{{ $texto }}" max="{{ max(1, $votos->sum()) }}" value="{{ $votos->get($clave, 0) }}"></progress>
                <b>{{ $votos->get($clave, 0) }}</b>
            </div>
        @endforeach
        @if($votos->sum())
            <p class="muted">El {{ number_format(100 * $votos->get('util', 0) / $votos->sum(), 1, ',', ' ') }} % de las valoraciones fue «Útil» ({{ $votos->get('util', 0) }} de {{ $votos->sum() }}).</p>
        @else
            <p class="muted">Aún no hay valoraciones para calcular el porcentaje de utilidad.</p>
        @endif
    </section>
</div>

<div id="preguntas" class="section-heading">
    <div><span class="eyebrow">FRECUENCIA</span><h2>Preguntas agrupadas</h2></div>
</div>
<div class="panel-card">
    <p class="muted">Cada cifra cuenta las veces que se formuló la misma pregunta en este curso.</p>
    @forelse($preguntas as $pregunta)
        <div class="version-row">
            <div><strong>{{ $pregunta->pregunta }}</strong></div>
            <span class="pill neutral">{{ $pregunta->frecuencia }} {{ $pregunta->frecuencia == 1 ? 'vez' : 'veces' }}</span>
        </div>
    @empty
        <div class="empty-mini">Todavía no hay preguntas de estudiantes en esta página.</div>
    @endforelse
    @include('seguimiento.paginacion', ['pagina' => $preguntas, 'etiqueta' => 'Páginas de preguntas'])
</div>

<div id="valoraciones" class="section-heading">
    <div><span class="eyebrow">OPINIONES DEL CURSO</span><h2>Valoraciones y comentarios</h2></div>
</div>
<div class="panel-card">
    @forelse($valoraciones as $opinion)
        <div class="version-row">
            <div>
                <strong>{{ $opinion->pregunta }}</strong>
                <span>{{ $opinion->comentario ?? 'Sin comentario' }}</span>
            </div>
            <span class="pill {{ $opinion->utilidad === 'util' ? 'success' : 'neutral' }}">{{ $utilidades[$opinion->utilidad] }}</span>
        </div>
    @empty
        <div class="empty-mini">No hay valoraciones para mostrar.</div>
    @endforelse
    @include('seguimiento.paginacion', ['pagina' => $valoraciones, 'etiqueta' => 'Páginas de valoraciones'])
</div>

<div id="reportes" class="section-heading">
    <div><span class="eyebrow">REVISIÓN DOCENTE</span><h2>Reportes del curso</h2></div>
</div>
<nav class="toolbar" aria-label="Filtrar por estado del reporte">
    @foreach(['todos' => 'Todos', 'pendiente' => 'Pendientes', 'revisado' => 'Revisados', 'resuelto' => 'Resueltos'] as $clave => $texto)
        <a class="btn {{ $filtro === $clave ? 'btn-primary' : 'btn-outline' }}"
           href="{{ route('seguimiento.index', [$curso, 'estado' => $clave]) }}#reportes"
           @if($filtro === $clave) aria-current="page" @endif>
            {{ $texto }} ({{ $clave === 'todos' ? $conteos->sum() : $conteos->get($clave, 0) }})
        </a>
    @endforeach
</nav>
<div class="answer-shell">
    @forelse($reportes as $reporte)
        <article class="panel-card">
            <div class="section-heading compact">
                <h3>{{ $motivos[$reporte->motivo] }}</h3>
                <span class="pill {{ $reporte->estado === 'resuelto' ? 'success' : 'neutral' }}">{{ ucfirst($reporte->estado) }}</span>
            </div>
            <p>{{ $reporte->detalle ?? 'El estudiante no agregó detalles.' }}</p>
            <details>
                <summary class="text-link">Ver pregunta y respuesta reportada</summary>
                <div class="version-row"><div><strong>{{ $reporte->pregunta }}</strong></div></div>
                <div class="answer-output">{!! nl2br(e($reporte->respuesta)) !!}</div>
            </details>
            @if($reporte->estado !== 'resuelto')
                <form class="form-actions" method="POST" action="{{ route('seguimiento.revisar', [$curso, $reporte->id]) }}">
                    @csrf
                    @method('PATCH')
                    @if($reporte->estado === 'pendiente')
                        <button type="submit" class="btn btn-outline" name="estado" value="revisado">Marcar revisado</button>
                    @endif
                    <button type="submit" class="btn btn-primary" name="estado" value="resuelto">Marcar resuelto</button>
                </form>
            @endif
        </article>
    @empty
        <div class="empty-mini">No hay reportes para el filtro seleccionado.</div>
    @endforelse
</div>
@include('seguimiento.paginacion', ['pagina' => $reportes, 'etiqueta' => 'Páginas de reportes'])
</div>
@endsection
