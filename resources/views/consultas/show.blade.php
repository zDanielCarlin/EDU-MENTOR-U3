@extends('layouts.app')
@section('title', 'Resultado de consulta')
@section('content')
<a class="back-link" href="{{ route('consultas.index') }}">← Volver al asistente</a>

<div class="page-heading">
  <div>
    <span class="eyebrow">CONSULTA ACADÉMICA</span>
    <h1>Resultado y fuentes</h1>
    <p>{{ $consulta->curso->nombre }} · {{ \Illuminate\Support\Carbon::parse($consulta->consultado_en)->format('d/m/Y H:i') }}</p>
  </div>
  <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
    @if($consulta->estado === 'respondida' && $consulta->respuesta)
      <button type="button" class="btn btn-outline" data-copy-answer>Copiar respuesta y fuentes</button>
    @endif
    <span class="pill {{ $consulta->estado === 'respondida' ? 'success' : ($consulta->estado === 'error' ? 'danger' : 'neutral') }}">
      {{ ucfirst(str_replace('_', ' ', $consulta->estado)) }}
    </span>
  </div>
</div>

<div class="answer-shell">
  <div class="panel-card">
    <div class="answer-block question-block">
      <span class="bubble-symbol">?</span>
      <div>
        <span class="eyebrow">TU PREGUNTA</span>
        <h3 id="copy-question">{{ $consulta->pregunta }}</h3>
      </div>
    </div>

    <div class="answer-block">
      <span class="bubble-symbol ai-symbol">✧</span>
      <div class="answer-text">
        <span class="eyebrow">RESPUESTA DE EDUMENTOR</span>
        @if($consulta->estado === 'respondida' && $consulta->respuesta)
          <div class="answer-output" id="copy-answer">{!! $respuestaHtml ?? nl2br(e($consulta->respuesta)) !!}</div>
        @elseif($consulta->estado === 'sin_evidencia')
          <p class="muted">No encontramos fragmentos publicados suficientemente relacionados. Solicita al docente documentos pertinentes o reformula la pregunta.</p>
        @else
          <p class="muted">La respuesta no está disponible. {{ $consulta->detalle_error ?? 'El servicio no completó la solicitud.' }}</p>
        @endif
      </div>
    </div>
  </div>

  <div class="panel-card">
    <div class="section-heading compact">
      <div>
        <span class="eyebrow">TRANSPARENCIA ACADÉMICA</span>
        <h2>Fuentes recuperadas ({{ $consulta->fuentes->count() }})</h2>
      </div>
    </div>
    @forelse($consulta->fuentes as $f)
      <div class="source-item" id="fuente-{{ $f->orden_fuente }}">
        <div class="source-number">[{{ $f->orden_fuente }}]</div>
        <div>
          <div style="display:flex;justify-content:space-between;gap:10px;align-items:center;flex-wrap:wrap">
            <strong>{{ $f->fragmento->version->material->titulo }}</strong>
            <a class="text-link" href="{{ route('documentos.download', $f->fragmento->version) }}">Descargar documento ↓</a>
          </div>
          <small>Versión {{ $f->fragmento->version->numero_version }} · Fragmento {{ $f->fragmento->orden }}</small>
          <p class="source-extract">“{!! $extractosResaltados[$f->id] ?? e(\Illuminate\Support\Str::limit($f->extracto_utilizado, 340)) !!}”</p>
          @if(mb_strlen($f->extracto_utilizado) > 340)
            <details>
              <summary>Leer el extracto completo guardado</summary>
              <p>{{ $f->extracto_utilizado }}</p>
            </details>
          @endif
        </div>
      </div>
    @empty
      <p class="muted">Sin fuentes registradas para esta interacción.</p>
    @endforelse
  </div>
</div>

<div class="meta-inline">
  <span>Proveedor: {{ $consulta->proveedor_ia ?? 'Ninguno' }}</span>
  <span>Modelo: {{ $consulta->modelo_ia ?? 'N/D' }}</span>
  <span>Tiempo: {{ $consulta->duracion_ms ?? 'N/D' }} ms</span>
  <span>Fuentes citables: {{ $consulta->fuentes->count() }}</span>
</div>

<x-retroalimentacion :consulta="$consulta" />
@endsection
