@extends('layouts.app')
@section('title', 'Banco de preguntas')
@section('content')
<link rel="stylesheet" href="{{ asset('assets/banco.css') }}">
<section class="banco" aria-labelledby="titulo-banco">
    <a class="back-link" href="{{ route('cursos.show', $curso) }}">← Volver a {{ $curso->nombre }}</a>
    <div class="page-heading">
        <div>
            <span class="eyebrow">{{ $curso->codigo }} · Uso docente</span>
            <h1 id="titulo-banco">Banco de preguntas</h1>
            <p>Guarda preguntas del curso y sus respuestas de referencia para evaluar al asistente y el Laboratorio A/B.</p>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
            <a class="btn btn-outline" href="{{ route('banco.export', $curso) }}">Exportar CSV ↓</a>
            @if($curso->estado === 'activo')
                <a class="btn btn-primary" href="{{ route('banco.create', $curso) }}">+ Nueva pregunta</a>
            @else
                <span class="pill neutral">Curso archivado · Solo lectura</span>
            @endif
        </div>
    </div>

    <form class="toolbar" action="{{ route('banco.index', $curso) }}" method="GET" role="search">
        <div class="search-wrap">
            <span aria-hidden="true">⌕</span>
            <input type="search" name="buscar" value="{{ $buscar }}" maxlength="120"
                   aria-label="Buscar en los enunciados" placeholder="Buscar en los enunciados">
        </div>
        <select class="field" name="estado" aria-label="Estado de la pregunta">
            <option value="todas" @selected($estado === 'todas')>Todas ({{ $totales->sum() }})</option>
            <option value="activa" @selected($estado === 'activa')>Activas ({{ $totales['activa'] ?? 0 }})</option>
            <option value="archivada" @selected($estado === 'archivada')>Archivadas ({{ $totales['archivada'] ?? 0 }})</option>
        </select>
        <button class="btn btn-outline" type="submit">Buscar</button>
        @if($buscar !== '' || $estado !== 'todas')
            <a class="text-link" href="{{ route('banco.index', $curso) }}">Limpiar</a>
        @endif
    </form>

    @if($curso->estado === 'activo')
        <details class="panel-card" style="padding:16px 20px;margin-bottom:20px">
            <summary class="text-link">Importar preguntas desde JSON o CSV</summary>
            <p class="muted tiny" style="margin:8px 0 12px">Acepta JSON con campos <code>enunciado</code>/<code>pregunta</code> y <code>respuesta_referencia</code>/<code>referencia</code> (como <code>casos.json</code>) o CSV de dos columnas.</p>
            <form method="POST" action="{{ route('banco.import', $curso) }}" enctype="multipart/form-data" class="inline-form">
                @csrf
                <input type="file" name="archivo" accept=".json,.csv,.txt" class="field" required>
                <button class="btn btn-primary" type="submit">Importar preguntas</button>
            </form>
        </details>
    @endif

    @if($preguntas->isEmpty())
        <div class="empty-state">
            <div class="empty-icon" aria-hidden="true">?</div>
            @if($totales->sum() === 0)
                <h3>Este curso aún no tiene preguntas</h3>
                @if($curso->estado === 'activo')
                    <p>Elige «Nueva pregunta» para registrar el primer enunciado o importa un archivo JSON/CSV.</p>
                @endif
            @else
                <h3>No hay preguntas en esta vista</h3>
                <a class="text-link" href="{{ route('banco.index', $curso) }}">Ver todas las preguntas</a>
            @endif
        </div>
    @else
        <div class="list-card">
            @foreach($preguntas as $pregunta)
                @php($activa = $pregunta->estado === 'activa')
                <article class="list-row" aria-labelledby="pregunta-{{ $pregunta->id }}">
                    <div class="list-main">
                        <div class="banco-meta">
                            <span class="pill {{ $activa ? 'success' : 'neutral' }}">{{ ucfirst($pregunta->estado) }}</span>
                            <span>N.º {{ $pregunta->id }} · {{ $pregunta->creado_en->format('d/m/Y') }}</span>
                        </div>
                        <h3 id="pregunta-{{ $pregunta->id }}">{{ $pregunta->enunciado }}</h3>
                        @if($pregunta->respuesta_referencia !== null)
                            <details>
                                <summary class="text-link">Respuesta de referencia</summary>
                                <p>{{ $pregunta->respuesta_referencia }}</p>
                            </details>
                        @else
                            <small>Sin respuesta de referencia</small>
                        @endif
                    </div>
                    @if($curso->estado === 'activo')
                        <div class="banco-acciones">
                            @if($activa)
                                <a class="btn btn-outline" href="{{ route('laboratorio.index', [$curso, 'banco_id' => $pregunta->id]) }}" title="Probar en el Laboratorio A/B">⚗ Lab A/B</a>
                                <a class="btn btn-outline" href="{{ route('consultas.index', ['curso_id' => $curso->id, 'pregunta' => $pregunta->enunciado]) }}" title="Probar en el asistente">✧ Probar</a>
                                <a class="btn btn-outline" href="{{ route('banco.edit', [$curso, $pregunta]) }}">Editar</a>
                                <form method="POST" action="{{ route('banco.destroy', [$curso, $pregunta]) }}"
                                      data-confirm="¿Archivar esta pregunta? Podrás restaurarla después.">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-outline" type="submit">Archivar</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('banco.restore', [$curso, $pregunta]) }}">
                                    @csrf @method('PATCH')
                                    <button class="btn btn-outline" type="submit">Restaurar</button>
                                </form>
                            @endif
                        </div>
                    @endif
                </article>
            @endforeach
        </div>
        @if($preguntas->hasPages())
            <nav class="banco-paginacion" aria-label="Páginas del banco">
                @if($preguntas->previousPageUrl())
                    <a class="text-link" href="{{ $preguntas->previousPageUrl() }}">← Anterior</a>
                @endif
                <span>Página {{ $preguntas->currentPage() }} de {{ $preguntas->lastPage() }}</span>
                @if($preguntas->nextPageUrl())
                    <a class="text-link" href="{{ $preguntas->nextPageUrl() }}">Siguiente →</a>
                @endif
            </nav>
        @endif
    @endif
</section>
@endsection
