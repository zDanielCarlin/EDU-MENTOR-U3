@extends('layouts.app')
@section('title', $curso->exists?'Editar curso':'Nuevo curso')
@section('content')
<div class="page-heading"><div><a class="back-link" href="{{route('cursos.index')}}">← Volver a cursos</a><h1>{{ $curso->exists?'Editar curso':'Crear un curso' }}</h1><p>Completa los datos básicos de la asignatura.</p></div></div>
<div class="form-shell"><div class="panel-card"><form method="POST" action="{{ $curso->exists?route('cursos.update',$curso):route('cursos.store') }}">@csrf @if($curso->exists)@method('PUT')@endif
 <div class="form-header"><span class="section-mark">▤</span><div><strong>Información académica</strong><p>Los campos marcados con * son obligatorios.</p></div></div>
 <div class="form-grid two"><div><label for="codigo">Código del curso *</label><input class="field" id="codigo" name="codigo" maxlength="30" value="{{old('codigo',$curso->codigo)}}" placeholder="ADI-2026-II" required></div>
 <div><label for="estado">Estado *</label><select class="field" name="estado" id="estado"><option value="activo" @selected(old('estado',$curso->estado??'activo')==='activo')>Activo</option><option value="archivado" @selected(old('estado',$curso->estado??'activo')==='archivado')>Archivado</option></select></div></div>
 <label for="nombre">Nombre del curso *</label><input class="field" id="nombre" name="nombre" maxlength="160" value="{{old('nombre',$curso->nombre)}}" placeholder="Ej. Aplicaciones Distribuidas I" required>
 <label for="descripcion">Descripción</label><textarea class="field" id="descripcion" name="descripcion" rows="5" placeholder="Objetivos, contenidos y enfoque del curso">{{old('descripcion',$curso->descripcion)}}</textarea>
 <div class="form-actions"><a class="btn btn-outline" href="{{route('cursos.index')}}">Cancelar</a><button type="submit" class="btn btn-primary">{{ $curso->exists?'Guardar cambios':'Crear curso' }} ↗</button></div>
 </form></div><aside class="help-card"><span class="help-art">✧</span><h3>Un curso, todo conectado</h3><p>Vincula estudiantes, publica materiales autorizados y habilita consultas académicas con evidencia.</p><div class="help-tip">Los códigos deben ser únicos entre las asignaturas.</div></aside></div>
@endsection
