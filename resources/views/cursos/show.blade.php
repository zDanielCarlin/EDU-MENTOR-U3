@extends('layouts.app')
@section('title', 'Detalle del curso')
@section('content')
<a class="back-link" href="{{ route('cursos.index') }}">← Volver a cursos</a>

<div class="detail-hero">
  <div>
    <span class="pill {{ $curso->estado === 'activo' ? 'success' : 'neutral' }}">{{ ucfirst($curso->estado) }}</span>
    <span class="course-code">{{ $curso->codigo }}</span>
    <h1>{{ $curso->nombre }}</h1>
    <p>{{ $curso->descripcion ?? 'Sin descripción disponible.' }}</p>
    <div class="detail-meta">Docente responsable: <strong>{{ $curso->docente->name }}</strong></div>
  </div>
  @if(auth()->user()->rol === 'docente')
    <div class="detail-actions">
      <a href="{{ route('cursos.edit', $curso) }}" class="btn btn-light-outline">Editar curso</a>
      <form method="POST" action="{{ route('cursos.destroy', $curso) }}" data-confirm="¿Eliminar este curso? Si tiene información relacionada se archivará.">
        @csrf @method('DELETE')
        <button class="btn btn-danger-light">Eliminar / archivar</button>
      </form>
    </div>
  @endif
</div>

@if(auth()->user()->rol === 'docente')
  <nav class="course-tools" aria-label="Herramientas docentes">
    <a class="btn btn-primary" href="{{ route('banco.index', $curso) }}">Banco de preguntas ({{ $curso->preguntas_banco_count ?? 0 }})</a>
    <a class="btn btn-outline" href="{{ route('seguimiento.index', $curso) }}">Seguimiento y reportes</a>
    <a class="btn btn-outline" href="{{ route('laboratorio.index', $curso) }}">⚗ Laboratorio A/B</a>
  </nav>
@endif

<div class="inline-stats">
  <span>▧ <strong>{{ $curso->materiales_count }}</strong> materiales</span>
  <span>♧ <strong>{{ $curso->estudiantes_count }}</strong> estudiantes</span>
  <span>◷ Código: {{ $curso->codigo }}</span>
</div>

<div class="section-heading">
  <div><span class="eyebrow">CONTENIDO DEL CURSO</span><h2>Materiales académicos</h2></div>
  @if(auth()->user()->rol === 'docente')
    <a class="btn btn-primary" href="{{ route('materiales.create') }}">+ Agregar material</a>
  @endif
</div>

@if($materiales->isEmpty())
  <div class="empty-state">
    <div class="empty-icon">▧</div>
    <h3>Aún no hay materiales {{ auth()->user()->rol === 'estudiante' ? 'publicados' : '' }}</h3>
    <p>Los documentos autorizados serán visibles aquí cuando el docente los registre.</p>
  </div>
@else
  <div class="list-card">
    @foreach($materiales as $material)
      <a class="list-row" href="{{ route('materiales.show', $material) }}">
        <span class="file-emblem">▧</span>
        <span class="list-main">
          <strong>{{ $material->titulo }}</strong>
          <small>{{ ucfirst($material->tipo) }} · {{ $material->unidad ?? 'Unidad no definida' }} · {{ $material->versiones_count }} versiones</small>
        </span>
        <span class="pill {{ $material->estado === 'publicado' ? 'success' : 'neutral' }}">{{ ucfirst($material->estado) }}</span>
        <span class="list-chevron">↗</span>
      </a>
    @endforeach
  </div>
@endif

@if(auth()->user()->rol === 'docente')
  <div class="section-heading mt-xl">
    <div><span class="eyebrow">CONTROL DE ACCESO</span><h2>Estudiantes inscritos</h2></div>
  </div>
  <div class="two-panel">
    <div class="panel-card">
      <h3>Asignar estudiante</h3>
      <p class="muted">La cuenta debe haber sido creada previamente desde Registro.</p>
      <form method="POST" action="{{ route('cursos.enroll', $curso) }}" class="inline-form">
        @csrf
        <input type="email" class="field" name="correo" required placeholder="correo@universidad.edu.pe">
        <button class="btn btn-primary">Inscribir</button>
      </form>

      <details style="margin-top:16px">
        <summary class="text-link">Inscripción masiva por lista de correos</summary>
        <form method="POST" action="{{ route('cursos.enroll', $curso) }}" style="margin-top:10px">
          @csrf
          <label for="correos_masivos">Correos separados por coma o salto de línea</label>
          <textarea id="correos_masivos" name="correos" class="field" rows="3" placeholder="alumno1@uns.edu.pe&#10;alumno2@uns.edu.pe" required></textarea>
          <div class="form-actions" style="margin-top:12px;padding-top:12px">
            <button class="btn btn-outline" type="submit">Inscribir lote</button>
          </div>
        </form>
      </details>
    </div>

    <div class="panel-card">
      <h3>Inscripciones activas ({{ $estudiantes->count() }})</h3>
      @forelse($estudiantes as $estudiante)
        <div class="student-row">
          <span class="avatar">{{ mb_strtoupper(mb_substr($estudiante->nombres, 0, 1)) }}</span>
          <div>
            <strong>{{ $estudiante->name }}</strong>
            <small>{{ $estudiante->correo }}</small>
          </div>
          <form method="POST" action="{{ route('cursos.unenroll', [$curso, $estudiante->id]) }}" data-confirm="¿Desactivar esta inscripción?">
            @csrf @method('DELETE')
            <button class="text-danger">Retirar</button>
          </form>
        </div>
      @empty
        <p class="muted">No hay estudiantes inscritos.</p>
      @endforelse

      @if(isset($estudiantesInactivos) && $estudiantesInactivos->isNotEmpty())
        <details style="margin-top:16px">
          <summary class="text-link">Inscripciones desactivadas ({{ $estudiantesInactivos->count() }})</summary>
          @foreach($estudiantesInactivos as $inactivo)
            <div class="student-row">
              <span class="avatar" style="opacity:.6">{{ mb_strtoupper(mb_substr($inactivo->nombres, 0, 1)) }}</span>
              <div>
                <strong>{{ $inactivo->name }}</strong>
                <small>{{ $inactivo->correo }}</small>
              </div>
              <form method="POST" action="{{ route('cursos.reenroll', [$curso, $inactivo->id]) }}">
                @csrf @method('PATCH')
                <button class="text-link" type="submit">Reactivar</button>
              </form>
            </div>
          @endforeach
        </details>
      @endif
    </div>
  </div>
@endif
@endsection
