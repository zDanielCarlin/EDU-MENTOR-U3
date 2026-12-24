@extends('layouts.app')
@section('title', 'Asistente académico')
@section('content')
<div class="page-heading">
  <div>
    <span class="eyebrow">ASISTENTE CON EVIDENCIA</span>
    <h1>Pregunta a EduMentor <span class="heading-spark">✧</span></h1>
    <p>Las respuestas se generan exclusivamente desde fragmentos de documentos académicos publicados.</p>
  </div>
  <span class="pill {{ $aiStatus['configured'] ? 'success' : 'neutral' }}">
    {{ $aiStatus['provider_label'] }} · {{ $aiStatus['model'] }}
  </span>
</div>

<div class="ai-workspace">
  <div class="ai-main">
    <div class="panel-card ask-card">
      <div class="ai-header">
        <div class="ai-bubble">✧</div>
        <div>
          <strong>Nueva consulta</strong>
          <p>Formula una pregunta específica sobre el contenido del curso.</p>
        </div>
      </div>

      <form action="{{ route('consultas.store') }}" method="POST" data-loading-text="Buscando fragmentos y generando respuesta...">
        @csrf
        <label for="curso_id">Selecciona tu curso</label>
        <select class="field" id="curso_id" name="curso_id" required>
          <option value="">Elige una asignatura</option>
          @foreach($cursos as $curso)
            <option value="{{ $curso->id }}" @selected((string) old('curso_id', $prefillCurso) === (string) $curso->id)>
              {{ $curso->codigo }} · {{ $curso->nombre }}
            </option>
          @endforeach
        </select>

        <div style="display:flex;justify-content:space-between;align-items:baseline">
          <label for="pregunta">¿Qué quieres aprender?</label>
          <small class="muted tiny" data-char-count="pregunta">0 / 1500</small>
        </div>
        <textarea id="pregunta" class="field question-field" name="pregunta" rows="6" minlength="10" maxlength="1500" required
                  placeholder="Ej. ¿Cuáles son las características de una arquitectura distribuida según los documentos del curso?">{{ old('pregunta', $prefillPregunta) }}</textarea>

        <div class="form-actions">
          <span class="muted tiny">✧ Usa contenido autorizado. No introduzcas datos personales sensibles.</span>
          <button class="btn btn-primary" type="submit" @disabled($cursos->isEmpty())>Generar respuesta ↗</button>
        </div>
      </form>
    </div>

    <div class="notice-card">
      <span>ⓘ</span>
      <p><strong>Transparencia RAG:</strong> si no hay fuentes relacionadas en el curso, el sistema registra <em>sin evidencia</em> y se abstiene sin inventar datos.</p>
    </div>
  </div>

  <div class="ai-side">
    <div class="panel-card history-panel">
      <div class="section-heading compact">
        <div>
          <span class="eyebrow">TU ACTIVIDAD</span>
          <h2>Historial reciente</h2>
        </div>
      </div>

      <form method="GET" action="{{ route('consultas.index') }}" class="history-filter">
        <input type="search" name="buscar" value="{{ $buscar }}" class="field" placeholder="Buscar en tu historial...">
        <select name="estado" class="field" aria-label="Filtrar por estado">
          <option value="">Todos los estados</option>
          <option value="respondida" @selected($filtroEstado === 'respondida')>Respondida</option>
          <option value="sin_evidencia" @selected($filtroEstado === 'sin_evidencia')>Sin evidencia</option>
          <option value="error" @selected($filtroEstado === 'error')>Con error</option>
        </select>
        <button class="btn btn-outline" type="submit" style="min-height:38px;padding:8px 12px">Filtrar</button>
      </form>

      @forelse($historial as $c)
        <a href="{{ route('consultas.show', $c) }}" class="history-item">
          <span class="history-icon">✧</span>
          <div>
            <strong>{{ \Illuminate\Support\Str::limit($c->pregunta, 65) }}</strong>
            <small>{{ $c->curso->nombre }} · {{ ucfirst(str_replace('_', ' ', $c->estado)) }}</small>
          </div>
          <span>↗</span>
        </a>
      @empty
        <div class="empty-mini">No hay consultas que coincidan con el filtro actual.</div>
      @endforelse
      <div class="pagination-container">{{ $historial->links() }}</div>
    </div>
  </div>
</div>
@endsection
