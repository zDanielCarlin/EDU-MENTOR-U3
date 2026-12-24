@extends('layouts.app')
@section('title', $pregunta->exists ? 'Editar pregunta' : 'Nueva pregunta')
@section('content')
<link rel="stylesheet" href="{{ asset('assets/banco.css') }}">
<section class="banco" aria-labelledby="titulo-formulario">
    <a class="back-link" href="{{ route('banco.index', $curso) }}">← Volver al banco de preguntas</a>
    <div class="page-heading">
        <div>
            <span class="eyebrow">{{ $curso->codigo }} · {{ $curso->nombre }}</span>
            <h1 id="titulo-formulario">{{ $pregunta->exists ? 'Editar pregunta' : 'Nueva pregunta' }}</h1>
            <p>Solo el docente responsable del curso puede consultar este banco.</p>
        </div>
    </div>
    <div class="form-shell">
        <div class="panel-card">
            <form method="POST" action="{{ $pregunta->exists ? route('banco.update', [$curso, $pregunta]) : route('banco.store', $curso) }}">
                @csrf
                @if($pregunta->exists)
                    @method('PUT')
                @endif
                @php
                    $texto = old('enunciado', $pregunta->enunciado);
                    $referencia = old('respuesta_referencia', $pregunta->respuesta_referencia);
                @endphp
                <label for="enunciado">Enunciado * <small>Entre 10 y 1500 caracteres</small></label>
                <textarea class="field" id="enunciado" name="enunciado" rows="4" required minlength="10" maxlength="1500"
                          placeholder="Escribe la pregunta tal como la formularía un estudiante.">{{ is_string($texto) ? $texto : '' }}</textarea>
                <label for="respuesta_referencia">Respuesta de referencia <small>Opcional, hasta 6000 caracteres</small></label>
                <textarea class="field" id="respuesta_referencia" name="respuesta_referencia" rows="7" maxlength="6000"
                          placeholder="Indica la respuesta esperada y el apartado del material que la respalda.">{{ is_string($referencia) ? $referencia : '' }}</textarea>
                <div class="form-actions">
                    <a class="btn btn-outline" href="{{ route('banco.index', $curso) }}">Cancelar</a>
                    <button class="btn btn-primary" type="submit">{{ $pregunta->exists ? 'Guardar cambios' : 'Guardar pregunta' }}</button>
                </div>
            </form>
        </div>
        <aside class="help-card">
            <span class="help-art" aria-hidden="true">?</span>
            <h3>Ejemplo de Aula Cóndor</h3>
            <p>¿Cuánto dura un préstamo ordinario?</p>
            <p>El préstamo dura tres días calendario, según el apartado 6 de la guía de operaciones.</p>
            <div class="help-tip">La referencia sirve para revisar una respuesta del asistente. El buscador solo consulta los materiales publicados.</div>
        </aside>
    </div>
</section>
@endsection
