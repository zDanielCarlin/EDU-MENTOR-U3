@extends('layouts.app')
@section('title', 'Diagnóstico de IA')
@section('content')
<div class="page-heading">
  <div>
    <span class="eyebrow">OBSERVABILIDAD · USO DOCENTE</span>
    <h1>Diagnóstico del motor de IA</h1>
    <p>Verifica la configuración activa del proveedor sin exponer claves secretas.</p>
  </div>
  <span class="pill {{ $aiStatus['configured'] ? 'success' : 'danger' }}">
    {{ $aiStatus['configured'] ? 'Motor configurado' : 'Configuración incompleta' }}
  </span>
</div>

<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-icon mint">✧</div>
    <div><p>Proveedor activo</p><strong>{{ $aiStatus['provider_label'] }}</strong></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon blue">◈</div>
    <div><p>Modelo</p><strong style="font-size:18px;word-break:break-word">{{ $aiStatus['model'] }}</strong></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon lavender">▤</div>
    <div><p>Fragmentos Top-K</p><strong>{{ $aiStatus['top_k'] }}</strong></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon peach">☍</div>
    <div><p>Host del endpoint</p><strong style="font-size:15px;word-break:break-word">{{ $aiStatus['endpoint_host'] }}</strong></div>
  </div>
</div>

<div class="two-panel">
  <section class="panel-card">
    <div class="form-header">
      <div class="section-mark">⚡</div>
      <div>
        <strong>Prueba de conectividad en vivo</strong>
        <p>Envía una petición mínima de diagnóstico al proveedor configurado en <code>.env</code>.</p>
      </div>
    </div>

    @if(is_array($prueba))
      <div class="alert {{ $prueba['ok'] ? 'alert-success' : 'alert-error' }}" role="status">
        <strong>{{ $prueba['ok'] ? '✓' : '!' }}</strong>
        <div>
          <div><strong>{{ $prueba['ok'] ? 'Conexión exitosa' : 'No se pudo completar la prueba' }}</strong> ({{ $prueba['latencia_ms'] }} ms)</div>
          <div>{{ $prueba['mensaje'] }}</div>
        </div>
      </div>
    @endif

    <form method="POST" action="{{ route('ia.probar') }}" data-loading-text="Probando conexión con el proveedor...">
      @csrf
      <p class="muted">La clave API permanece exclusivamente en el servidor y nunca se envía al navegador ni a los registros.</p>
      <div class="form-actions">
        <button class="btn btn-primary" type="submit">Ejecutar prueba de conexión ↗</button>
      </div>
    </form>
  </section>

  <section class="panel-card info-panel">
    <h3>Guía rápida de proveedores</h3>
    <ul class="clean-list">
      <li><strong>Google Gemini (recomendado en InfinityFree):</strong> define <code>EDUMENTOR_AI_PROVIDER=gemini</code>, modelo <code>gemini-2.5-flash</code> y endpoint HTTPS de <code>generativelanguage.googleapis.com</code>.</li>
      <li><strong>Ollama local (pruebas en PC):</strong> define <code>EDUMENTOR_AI_PROVIDER=ollama</code>, modelo <code>llama3.2:3b</code> y endpoint <code>http://127.0.0.1:11434/api/chat</code>.</li>
      <li><strong>OpenAI Responses API:</strong> define <code>EDUMENTOR_AI_PROVIDER=openai</code> con su clave en <code>EDUMENTOR_AI_API_KEY</code>.</li>
    </ul>
    <p class="muted tiny">Si no hay fragmentos publicados pertinentes para una pregunta, EduMentor se abstiene sin invocar al modelo.</p>
  </section>
</div>
@endsection
