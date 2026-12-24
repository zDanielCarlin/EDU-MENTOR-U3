<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Consulta;
use App\Models\Curso;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Orquestador del flujo RAG y del Laboratorio de comparación A/B.
 */
class RagService
{
    public function __construct(
        private readonly LexicalRetriever $retriever,
        private readonly RealAiClient $ai,
    ) {}

    public function ask(Curso $curso, Usuario $usuario, string $pregunta): Consulta
    {
        $inicio = microtime(true);

        $consulta = Consulta::create([
            'curso_id' => $curso->id,
            'estudiante_id' => $usuario->id,
            'pregunta' => $pregunta,
            'estado' => 'pendiente',
        ]);

        $topK = (int) config('services.edumentor_ai.top_k', 4);
        $fuentes = $this->retriever->search($curso->id, $pregunta, $topK);

        if ($fuentes->isEmpty()) {
            $consulta->update([
                'estado' => 'sin_evidencia',
                'detalle_error' => 'No se encontraron fragmentos publicados que coincidan con la pregunta.',
                'duracion_ms' => (int) ((microtime(true) - $inicio) * 1000),
                'respondido_en' => now(),
            ]);

            return $consulta->fresh();
        }

        $refs = $fuentes->map(fn ($f) => [
            'titulo' => $f->version->material->titulo,
            'texto' => $f->texto,
        ])->all();

        try {
            $result = $this->ai->complete($pregunta, $refs);

            DB::transaction(function () use ($consulta, $result, $fuentes, $inicio) {
                $consulta->update([
                    'respuesta' => $result['texto'],
                    'estado' => 'respondida',
                    'proveedor_ia' => $result['proveedor'],
                    'modelo_ia' => $result['modelo'],
                    'duracion_ms' => (int) ((microtime(true) - $inicio) * 1000),
                    'respondido_en' => now(),
                ]);

                foreach ($fuentes as $i => $fragmento) {
                    $consulta->fuentes()->create([
                        'fragmento_id' => $fragmento->id,
                        'orden_fuente' => $i + 1,
                        'extracto_utilizado' => mb_substr($fragmento->texto, 0, 1800),
                    ]);
                }
            });
        } catch (Throwable $e) {
            Log::warning('EduMentor RAG generación fallida', [
                'consulta_id' => $consulta->id,
                'provider' => $this->ai->provider(),
                'error' => $e->getMessage(),
            ]);

            $detalle = $e instanceof RuntimeException
                ? mb_substr($e->getMessage(), 0, 480)
                : 'No se completó la generación. Verifica el servicio de IA y la configuración del servidor.';

            $consulta->update([
                'estado' => 'error',
                'detalle_error' => $detalle,
                'duracion_ms' => (int) ((microtime(true) - $inicio) * 1000),
                'respondido_en' => now(),
            ]);
        }

        return $consulta->fresh();
    }

    /**
     * Ejecuta una comparación A/B controlada para el Laboratorio docente.
     * Condición A: LLM sin fuentes. Condición B: EduMentor RAG (BM25 + LLM con citas).
     *
     * @return array<string, mixed>
     */
    public function compareAb(Curso $curso, string $pregunta, bool $soloRecuperacion = false): array
    {
        $topK = (int) config('services.edumentor_ai.top_k', 4);
        $inicioBusq = microtime(true);
        $fuentes = $this->retriever->search($curso->id, $pregunta, $topK);
        $busquedaMs = (int) round((microtime(true) - $inicioBusq) * 1000);

        $fragmentos = $fuentes->values()->map(function ($f, int $idx) use ($pregunta): array {
            return [
                'orden' => $idx + 1,
                'fragmento_id' => $f->id,
                'material' => $f->version->material->titulo,
                'version' => $f->version->numero_version,
                'chunk' => $f->orden,
                'score' => round((float) ($f->relevance_score ?? 0), 3),
                'texto' => $f->texto,
                'resaltado' => $this->retriever->highlightEvidence($f->texto, $pregunta),
            ];
        })->all();

        $resultado = [
            'pregunta' => $pregunta,
            'terminos' => $this->retriever->queryTerms($pregunta),
            'busqueda_ms' => $busquedaMs,
            'fragmentos' => $fragmentos,
            'solo_recuperacion' => $soloRecuperacion,
            'ia_configurada' => $this->ai->configured(),
            'condicion_a' => null,
            'condicion_b' => null,
        ];

        if ($soloRecuperacion) {
            return $resultado;
        }

        // Condición A: sin extractos documentales
        $tA = microtime(true);
        try {
            $resA = $this->ai->completeWithoutSources($pregunta);
            $resultado['condicion_a'] = [
                'estado' => 'respondida',
                'texto' => $resA['texto'],
                'proveedor' => $resA['proveedor'],
                'modelo' => $resA['modelo'],
                'ms' => (int) round((microtime(true) - $tA) * 1000),
            ];
        } catch (Throwable $e) {
            $resultado['condicion_a'] = [
                'estado' => 'error',
                'error' => $e->getMessage(),
                'ms' => (int) round((microtime(true) - $tA) * 1000),
            ];
        }

        // Condición B: con extractos RAG recuperados por BM25
        $tB = microtime(true);
        if ($fuentes->isEmpty()) {
            $resultado['condicion_b'] = [
                'estado' => 'sin_evidencia',
                'texto' => 'Abstención controlada: no se hallaron fragmentos publicados pertinentes en este curso.',
                'ms' => $busquedaMs,
                'citas' => 0,
            ];
        } else {
            try {
                $refs = $fuentes->map(fn ($f) => [
                    'titulo' => $f->version->material->titulo,
                    'texto' => $f->texto,
                ])->all();
                $resB = $this->ai->complete($pregunta, $refs);
                preg_match_all('/\[(\d+)\]/', $resB['texto'], $citas);
                $resultado['condicion_b'] = [
                    'estado' => 'respondida',
                    'texto' => $resB['texto'],
                    'proveedor' => $resB['proveedor'],
                    'modelo' => $resB['modelo'],
                    'ms' => (int) round((microtime(true) - $tB) * 1000) + $busquedaMs,
                    'citas' => count(array_unique($citas[1] ?? [])),
                ];
            } catch (Throwable $e) {
                $resultado['condicion_b'] = [
                    'estado' => 'error',
                    'error' => $e->getMessage(),
                    'ms' => (int) round((microtime(true) - $tB) * 1000) + $busquedaMs,
                    'citas' => 0,
                ];
            }
        }

        return $resultado;
    }

    /**
     * Resultados verificados del experimento emparejado A/B (20 preguntas, llama3.2:3b, Unidad III).
     *
     * @return array<string, mixed>
     */
    public function benchmarkSummary(): array
    {
        return [
            'modelo' => 'llama3.2:3b (experimento emparejado U3)',
            'n_total' => 20,
            'grupos' => [
                [
                    'nombre' => 'Total (20 preguntas)',
                    'a_exactitud' => 0.65, 'b_exactitud' => 1.95,
                    'a_fidelidad' => 0.95, 'b_fidelidad' => 1.95,
                    'a_sin_respaldo' => 50.0, 'b_sin_respaldo' => 2.86,
                    'a_completas' => 4, 'b_completas' => 19,
                    'a_mediana_ms' => 1841, 'b_mediana_ms' => 1829,
                ],
                [
                    'nombre' => 'Datos locales del curso (8)',
                    'a_exactitud' => 0.13, 'b_exactitud' => 2.00,
                    'a_fidelidad' => 0.25, 'b_fidelidad' => 2.00,
                    'a_sin_respaldo' => 60.0, 'b_sin_respaldo' => 0.0,
                    'a_completas' => 0, 'b_completas' => 8,
                    'a_mediana_ms' => 1528, 'b_mediana_ms' => 1829,
                ],
                [
                    'nombre' => 'Preguntas técnicas (8)',
                    'a_exactitud' => 0.50, 'b_exactitud' => 1.88,
                    'a_fidelidad' => 1.13, 'b_fidelidad' => 1.88,
                    'a_sin_respaldo' => 47.62, 'b_sin_respaldo' => 5.0,
                    'a_completas' => 0, 'b_completas' => 7,
                    'a_mediana_ms' => 2874, 'b_mediana_ms' => 2098,
                ],
                [
                    'nombre' => 'Control sin evidencia (4)',
                    'a_exactitud' => 2.00, 'b_exactitud' => 2.00,
                    'a_fidelidad' => 2.00, 'b_fidelidad' => 2.00,
                    'a_sin_respaldo' => 0.0, 'b_sin_respaldo' => 0.0,
                    'a_completas' => 4, 'b_completas' => 4,
                    'a_mediana_ms' => 689, 'b_mediana_ms' => 1186,
                ],
            ],
        ];
    }
}
