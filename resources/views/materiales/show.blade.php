@extends('layouts.app')
@section('title', 'Detalle del material')
@section('content')
<a class="back-link" href="{{ route('materiales.index') }}">← Volver a materiales</a>

<div class="detail-hero detail-hero-material">
  <div>
    <span class="pill {{ $material->estado === 'publicado' ? 'success' : 'neutral' }}">{{ ucfirst($material->estado) }}</span>
    <span class="course-code">{{ ucfirst($material->tipo) }}</span>
    <h1>{{ $material->titulo }}</h1>
    <p>{{ $material->descripcion ?? 'Sin descripción.' }}</p>
    <div class="detail-meta">{{ $material->curso->nombre }} · {{ $material->unidad ?? 'Sin unidad' }} · {{ $material->tema ?? 'Sin tema' }}</div>
  </div>
  @if(auth()->user()->rol === 'docente')
    <div class="detail-actions">
      <a class="btn btn-light-outline" href="{{ route('materiales.edit', $material) }}">Editar material</a>
      <form method="POST" action="{{ route('materiales.destroy', $material) }}" data-confirm="¿Eliminar el material? Si tiene versiones se archivará.">
        @csrf @method('DELETE')
        <button class="btn btn-danger-light">Eliminar / archivar</button>
      </form>
    </div>
  @endif
</div>

@if(auth()->user()->rol === 'docente')
  <div class="course-tools">
    <span class="muted tiny" style="font-weight:700">Cambio rápido de estado:</span>
    @foreach(['borrador' => 'Borrador', 'publicado' => 'Publicado', 'archivado' => 'Archivado'] as $est => $lbl)
      <form method="POST" action="{{ route('materiales.estado', $material) }}">
        @csrf @method('PATCH')
        <input type="hidden" name="estado" value="{{ $est }}">
        <button type="submit" class="btn {{ $material->estado === $est ? 'btn-primary' : 'btn-outline' }}"
                @disabled($material->estado === $est) style="min-height:34px;padding:6px 13px">
          {{ $lbl }}
        </button>
      </form>
    @endforeach
  </div>
@endif

<div class="section-heading">
  <div><span class="eyebrow">DOCUMENTOS AUTORIZADOS</span><h2>Versiones y procesamiento</h2></div>
</div>

<div class="two-panel two-panel-unequal">
  <div class="panel-card">
    <h3>Documentos indexados</h3>
    <p class="muted">Solo los documentos con texto extraíble de materiales publicados se usan como fuentes RAG.</p>
    @forelse($material->versiones->sortByDesc('numero_version') as $v)
      <div class="version-row" style="flex-wrap:wrap">
        <span class="file-emblem">↳</span>
        <div>
          <strong>Versión {{ $v->numero_version }} — {{ $v->nombre_archivo }}</strong>
          <small>
            {{ $v->fragmentos->count() }} fragmentos · {{ number_format($v->tamano_bytes / 1024, 1) }} KB · {{ $v->creado_en }}
            · SHA-256: <code>{{ substr($v->hash_sha256, 0, 12) }}…</code>
          </small>
        </div>
        <span class="pill {{ $v->estado_procesamiento === 'listo' ? 'success' : 'neutral' }}">{{ ucfirst($v->estado_procesamiento) }}</span>
        <a class="text-link" href="{{ route('documentos.download', $v) }}">Descargar ↓</a>

        @if(auth()->user()->rol === 'docente' && $v->fragmentos->isNotEmpty())
          <details class="chunks-preview">
            <summary class="text-link">Inspeccionar {{ $v->fragmentos->count() }} fragmentos indexados</summary>
            <div class="chunks-list">
              @foreach($v->fragmentos as $frag)
                <div class="chunk-item">
                  <div class="chunk-head">
                    <strong>Fragmento #{{ $frag->orden }}</strong>
                    <span class="muted tiny">{{ count(preg_split('/\s+/u', trim($frag->texto), -1, PREG_SPLIT_NO_EMPTY) ?: []) }} palabras</span>
                  </div>
                  <p>{{ $frag->texto }}</p>
                </div>
              @endforeach
            </div>
          </details>
        @endif
      </div>
    @empty
      <div class="empty-mini">No se han cargado archivos de texto todavía.</div>
    @endforelse
  </div>

  @if(auth()->user()->rol === 'docente')
    <div class="panel-card upload-card">
      <h3>Subir una versión</h3>
      <p class="muted">TXT, MD o PDF con texto seleccionable. Máximo 5 MB.</p>
      <form method="POST" action="{{ route('documentos.store', $material) }}" enctype="multipart/form-data" data-loading-text="Extrayendo e indexando fragmentos...">
        @csrf
        <label class="dropzone" for="documento">
          <span>⇪</span>
          <strong>Seleccionar documento</strong>
          <small>Se dividirá en fragmentos de 180 palabras con solapamiento de 35</small>
          <input id="documento" name="documento" type="file" accept=".txt,.md,.pdf" required>
        </label>
        <button class="btn btn-primary btn-block">Procesar documento ↗</button>
      </form>
      <p class="muted tiny">Los PDF escaneados sin texto requieren OCR externo; no se simula esa capacidad.</p>
    </div>
  @else
    <div class="panel-card info-panel">
      <div class="help-art">✧</div>
      <h3>Consulta con fuentes</h3>
      <p>Realiza preguntas sobre este curso en el asistente académico.</p>
      <a class="btn btn-primary" href="{{ route('consultas.index', ['curso_id' => $material->curso_id]) }}">Hacer una pregunta →</a>
    </div>
  @endif
</div>
@endsection
