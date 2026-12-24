<div class="section-heading">
    <div><span class="eyebrow">TU EXPERIENCIA</span><h2>¿Qué te pareció la respuesta?</h2></div>
</div>
<p class="muted">Tu docente verá la pregunta y tu opinión sin los datos de tu cuenta. Evita incluir nombres, correos o códigos personales.</p>
<div class="two-panel">
    <form class="panel-card" action="{{ route('consultas.valorar', $consulta) }}" method="POST">
        @csrf
        @method('PUT')
        <h3>Valorar la respuesta</h3>
        <label for="utilidad">¿Cuánto te ayudó?</label>
        <select id="utilidad" name="utilidad" class="field" required>
            <option value="">Elige una opción</option>
            @foreach($utilidades as $clave => $texto)
                <option value="{{ $clave }}" @selected(old('utilidad', $valoracion?->utilidad) === $clave)>{{ $texto }}</option>
            @endforeach
        </select>
        <label for="comentario">Comentario <small>Opcional, hasta 500 caracteres</small></label>
        <textarea id="comentario" name="comentario" class="field" rows="3" maxlength="500"
            placeholder="¿Qué te ayudó o qué te faltó entender?">{{ is_string(old('comentario')) ? old('comentario') : $valoracion?->comentario }}</textarea>
        <div class="form-actions"><button class="btn btn-primary" type="submit">{{ $valoracion ? 'Actualizar valoración' : 'Guardar valoración' }}</button></div>
    </form>
    <form class="panel-card" action="{{ route('consultas.reportar', $consulta) }}" method="POST">
        @csrf
        <h3>Reportar un problema</h3>
        <label for="motivo">¿Qué necesita revisión?</label>
        <select id="motivo" name="motivo" class="field" required>
            <option value="">Elige un motivo</option>
            @foreach($motivos as $clave => $texto)
                <option value="{{ $clave }}" @selected(old('motivo') === $clave)>{{ $texto }}</option>
            @endforeach
        </select>
        <label for="detalle">Detalle <small>Opcional, hasta 1500 caracteres</small></label>
        <textarea id="detalle" name="detalle" class="field" rows="3" maxlength="1500"
            placeholder="Indica el dato o la fuente que el docente debería revisar.">{{ is_string(old('detalle')) ? old('detalle') : '' }}</textarea>
        <div class="form-actions"><button class="btn btn-outline" type="submit">Enviar reporte</button></div>
    </form>
</div>
@if($reportes->isNotEmpty())
    <div class="section-heading"><h2>Mis reportes de esta respuesta</h2></div>
    <div class="list-card">
        @foreach($reportes as $reporte)
            <div class="list-row">
                <span class="list-main"><strong>{{ $motivos[$reporte->motivo] }}</strong></span>
                <span class="pill {{ $reporte->estado === 'resuelto' ? 'success' : 'neutral' }}">{{ ucfirst($reporte->estado) }}</span>
            </div>
        @endforeach
    </div>
@endif
