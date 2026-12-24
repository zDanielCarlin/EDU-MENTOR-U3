@extends('layouts.app')
@section('title','Cursos')
@section('content')
<div class="page-heading"><div><span class="eyebrow">GESTIÓN ACADÉMICA</span><h1>Cursos</h1><p>{{ auth()->user()->rol==='docente'?'Administra tus asignaturas y coordina el aprendizaje.':'Explora las asignaturas a las que estás inscrito.' }}</p></div>
 @if(auth()->user()->rol==='docente')<a class="btn btn-primary" href="{{ route('cursos.create') }}">+ Nuevo curso</a>@endif
</div>
<form method="GET" class="toolbar"><div class="search-wrap"><span>⌕</span><input type="search" name="buscar" value="{{ request('buscar') }}" placeholder="Buscar por nombre o código..."></div><button class="btn btn-outline" type="submit">Buscar</button>@if(request('buscar'))<a class="text-link" href="{{route('cursos.index')}}">Limpiar</a>@endif</form>
@if($cursos->isEmpty())<div class="empty-state"><div class="empty-icon">▤</div><h3>No encontramos cursos</h3><p>{{ auth()->user()->rol==='docente'?'Crea uno para comenzar.':'Pide a un docente que te inscriba.' }}</p></div>
@else<div class="course-grid">
 @foreach($cursos as $curso)
  <a href="{{ route('cursos.show',$curso) }}" class="course-card"><div class="course-card-top"><span class="course-code">{{ $curso->codigo }}</span><span class="pill {{ $curso->estado==='activo'?'success':'neutral' }}">{{ ucfirst($curso->estado) }}</span></div>
   <div class="course-icon">▤</div><h3>{{ $curso->nombre }}</h3><p>{{ \Illuminate\Support\Str::limit($curso->descripcion??'Sin descripción.',98) }}</p><div class="card-foot"><span>▧ {{ $curso->materiales_count }} materiales</span><span>Ver detalle ↗</span></div>
  </a>
 @endforeach
</div><div class="pagination-container">{{ $cursos->links() }}</div>@endif
@endsection
