@extends('layouts.app')
@section('title', 'Laboratorio A/B')
@section('content')
<a class="back-link" href="{{ route('cursos.show', $curso) }}">← Volver a {{ $curso->nombre }}</a>

<div class="page-heading">
  <div>
    <span class="eyebrow">EVALUACIÓN EXPERIMENTAL · {{ $curso->codigo }}</span>
    <h1>Laboratorio A/B <span class="heading-spark">✧</span></h1>
    <p>Contrasta en vivo la <strong>Condición A</strong> (LLM sin fuentes) frente a la <strong>Condición B</strong> (EduMentor RAG con BM25 y citas verificables).</p>
  </div>
  <span class="pill {{ $aiStatus['configured'] ? 'success' : 'neutral' }}">
    {{ $aiStatus['provider_label'] }} · {{ $aiStatus['model'] }}
  </span>
</div>

<section class="panel-card">
  <div class="form-header">
    <div class="section-mark">⚗</div>
    <div>
      <strong>Comparador interactivo A vs B</strong>
      <p>Selecciona una pregunta del banco del curso o escribe una consulta propia para inspeccionar recuperación BM25 y respuestas.</p>
    </div>
  </div>

  <form method="POST" action="{{ route('laboratorio.compare', $curso) }}" data-loading-text="Ejecutando evaluación A/B...">
    @csrf
    @if($preguntasBanco->isNotEmpty())
      <label for="selector_banco">Cargar desde el banco de preguntas del curso <small>(opcional)</small></label>
      <select id="selector_banco" name="pregunta_banco_id" class="field" data-banco-selector>
        <option value="">— Escribir una pregunta personalizada —</option>
        @foreach($preguntasBanco as $pb)
          <option value="{{ $pb->id }}"
                  data-enunciado="{{ $pb->enunciado }}"
                  @selected((string) old('pregunta_banco_id', $prefillBancoId) === (string) $pb->id)>
            #{{ $pb->id }} · {{ \Illuminate\Support\Str::limit($pb->enunciado, 110) }}
          </option>
        @endforeach
      </select>
    @endif

    <label for="pregunta_ab">Pregunta a evaluar</label>
    <textarea id="pregunta_ab" name="pregunta" class="field" rows="3" minlength="10" maxlength="1500" required
              placeholder="Ej. ¿Qué ventaja y qué costo tienen los microservicios según los documentos del curso?">{{ old('pregunta', $prefillPregunta) }}</textarea>

    <div class="form-grid two">
      <div>
        <label for="modo">Modo de ejecución</label>
        <select id="modo" name="modo" class="field">
          <option value="completo" @selected(old('modo') !== 'solo_recuperacion')>Comparación completa A vs B (recuperación BM25 + IA real)</option>
          <option value="solo_recuperacion" @selected(old('modo') === 'solo_recuperacion')>Solo recuperación BM25 (instantáneo, sin consumir cuota IA)</option>
        </select>
      </div>
      <div style="display:flex;align-items:flex-end">
        <button class="btn btn-primary btn-block" type="submit">Ejecutar comparación A/B ↗</button>
      </div>
    </div>
  </form>
</section>

@if($resultado)
  <div class="section-heading mt-xl">
    <div>
      <span class="eyebrow">RESULTADO DE LA CORRIDA</span>
      <h2>Contrastación en vivo</h2>
    </div>
    <span class="pill neutral">Búsqueda BM25: {{ $resultado['busqueda_ms'] }} ms · {{ count($resultado['fragmentos']) }} fragmento(s)</span>
  </div>

  @if($referencia)
    <div class="notice-card" style="margin-top:0;margin-bottom:18px">
      <span>★</span>
      <p><strong>Respuesta de referencia del banco:</strong> {{ $referencia }}</p>
    </div>
  @endif

  @if(! $resultado['solo_recuperacion'])
    <div class="two-panel">
      <article class="panel-card ab-card ab-card-a">
        <div class="section-heading compact">
          <div>
            <span class="eyebrow">CONDICIÓN A · LÍNEA BASE</span>
            <h3>LLM sin extractos del curso</h3>
          </div>
          <span class="pill neutral">{{ $resultado['condicion_a']['ms'] ?? 0 }} ms</span>
        </div>
        @if(($resultado['condicion_a']['estado'] ?? '') === 'respondida')
          <div class="answer-output">{!! nl2br(e($resultado['condicion_a']['texto'])) !!}</div>
          <div class="meta-inline">
            <span>{{ $resultado['condicion_a']['proveedor'] }}</span>
            <span>{{ $resultado['condicion_a']['modelo'] }}</span>
            <span>Citas documentales: 0</span>
          </div>
        @else
          <p class="muted">{{ $resultado['condicion_a']['error'] ?? 'No disponible.' }}</p>
        @endif
      </article>

      <article class="panel-card ab-card ab-card-b">
        <div class="section-heading compact">
          <div>
            <span class="eyebrow">CONDICIÓN B · EDUMENTOR RAG</span>
            <h3>BM25 + LLM con fuentes verificables</h3>
          </div>
          <span class="pill {{ ($resultado['condicion_b']['estado'] ?? '') === 'respondida' ? 'success' : 'neutral' }}">
            {{ $resultado['condicion_b']['ms'] ?? 0 }} ms
          </span>
        </div>
        @if(($resultado['condicion_b']['estado'] ?? '') === 'respondida')
          <div class="answer-output">{!! nl2br(e($resultado['condicion_b']['texto'])) !!}</div>
          <div class="meta-inline">
            <span>{{ $resultado['condicion_b']['proveedor'] }}</span>
            <span>{{ $resultado['condicion_b']['modelo'] }}</span>
            <span>Citas detectadas: {{ $resultado['condicion_b']['citas'] }}</span>
          </div>
        @elseif(($resultado['condicion_b']['estado'] ?? '') === 'sin_evidencia')
          <p class="muted"><strong>Abstención responsable:</strong> {{ $resultado['condicion_b']['texto'] }}</p>
        @else
          <p class="muted">{{ $resultado['condicion_b']['error'] ?? 'No disponible.' }}</p>
        @endif
      </article>
    </div>
  @endif

  <section class="panel-card" style="margin-top:18px">
    <div class="section-heading compact">
      <div>
        <span class="eyebrow">RECUPERACIÓN LÉXICA BM25</span>
        <h3>Fragmentos recuperados del curso</h3>
      </div>
      @if(! empty($resultado['terminos']))
        <div class="token-row">
          @foreach($resultado['terminos'] as $t)
            <span class="token-chip">{{ $t }}</span>
          @endforeach
        </div>
      @endif
    </div>
    @forelse($resultado['fragmentos'] as $frag)
      <div class="source-item">
        <div class="source-number">[{{ $frag['orden'] }}]</div>
        <div>
          <div style="display:flex;justify-content:space-between;gap:10px;align-items:center;flex-wrap:wrap">
            <strong>{{ $frag['material'] }}</strong>
            <span class="pill success">Score BM25: {{ number_format($frag['score'], 3) }}</span>
          </div>
          <small>Versión {{ $frag['version'] }} · Fragmento #{{ $frag['chunk'] }}</small>
          <p>{!! $frag['resaltado'] !!}</p>
        </div>
      </div>
    @empty
      <div class="empty-mini">No se recuperaron fragmentos publicados para esta pregunta. En producción, EduMentor registra <strong>sin_evidencia</strong> y no invoca al modelo.</div>
    @endforelse
  </section>
@endif

<div class="section-heading mt-xl">
  <div>
    <span class="eyebrow">EVIDENCIA EMPÍRICA VERIFICADA · UNIDAD III</span>
    <h2>Resultados del experimento emparejado A/B ({{ $benchmark['n_total'] }} casos)</h2>
  </div>
  <span class="pill success">{{ $benchmark['modelo'] }}</span>
</div>

<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-icon mint">↑</div>
    <div><p>Exactitud media (0–2)</p><strong>0.65 → 1.95</strong></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon blue">✓</div>
    <div><p>Respuestas completas</p><strong>4 → 19 / 20</strong></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon lavender">↓</div>
    <div><p>Afirmaciones sin respaldo</p><strong>50% → 2.9%</strong></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon peach">◷</div>
    <div><p>Latencia mediana (B)</p><strong>1 829 ms</strong></div>
  </div>
</div>

<section class="panel-card">
  <div class="ab-table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Subconjunto</th>
          <th>Exactitud A (sin RAG)</th>
          <th>Exactitud B (con RAG)</th>
          <th>Sin respaldo A → B</th>
          <th>Completas A → B</th>
          <th>Mediana B</th>
        </tr>
      </thead>
      <tbody>
        @foreach($benchmark['grupos'] as $g)
          <tr>
            <td><strong>{{ $g['nombre'] }}</strong></td>
            <td>
              <div class="bar-cell">
                <span>{{ number_format($g['a_exactitud'], 2) }}</span>
                <div class="mini-bar"><i style="width:{{ min(100, ($g['a_exactitud'] / 2) * 100) }}%;background:#9fb0c5"></i></div>
              </div>
            </td>
            <td>
              <div class="bar-cell">
                <strong>{{ number_format($g['b_exactitud'], 2) }}</strong>
                <div class="mini-bar"><i style="width:{{ min(100, ($g['b_exactitud'] / 2) * 100) }}%;background:var(--mint)"></i></div>
              </div>
            </td>
            <td>{{ number_format($g['a_sin_respaldo'], 1) }}% → <strong>{{ number_format($g['b_sin_respaldo'], 1) }}%</strong></td>
            <td>{{ $g['a_completas'] }} → <strong>{{ $g['b_completas'] }}</strong></td>
            <td>{{ number_format($g['b_mediana_ms']) }} ms</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</section>
@endsection
