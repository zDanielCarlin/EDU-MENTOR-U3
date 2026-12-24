@extends('layouts.app')
@section('title','Materiales')
@section('content')
<div class="page-heading"><div><span class="eyebrow">BIBLIOTECA ACADÉMICA</span><h1>Materiales</h1><p>Documentos, guías y recursos organizados por curso.</p></div>@if(auth()->user()->rol==='docente')<a class="btn btn-primary" href="{{route('materiales.create')}}">+ Nuevo material</a>@endif</div>
<form class="toolbar" method="GET"><div class="search-wrap"><span>⌕</span><input type="search" name="buscar" placeholder="Buscar materiales por título..." value="{{request('buscar')}}"></div><button type="submit" class="btn btn-outline">Buscar</button>@if(request('buscar'))<a href="{{route('materiales.index')}}" class="text-link">Limpiar</a>@endif</form>
@if($materiales->isEmpty())<div class="empty-state"><div class="empty-icon">▧</div><h3>No hay materiales disponibles</h3><p>{{auth()->user()->rol==='docente'?'Crea un material y adjunta un PDF o TXT para habilitar las consultas.':'Los docentes publicarán los materiales en sus cursos.'}}</p></div>
@else<div class="resource-grid">@foreach($materiales as $m)
<a class="resource-card" href="{{route('materiales.show',$m)}}"><div class="resource-top"><span class="file-emblem">▧</span><span class="pill {{ $m->estado==='publicado'?'success':'neutral' }}">{{ucfirst($m->estado)}}</span></div><span class="resource-label">{{strtoupper($m->tipo)}} · {{ $m->unidad??'General' }}</span><h3>{{$m->titulo}}</h3><p>{{\Illuminate\Support\Str::limit($m->descripcion??'Material académico.',100)}}</p><div class="card-foot"><span>{{ $m->curso->nombre }}</span><span>↗</span></div></a>
@endforeach</div><div class="pagination-container">{{$materiales->links()}}</div>@endif
@endsection
