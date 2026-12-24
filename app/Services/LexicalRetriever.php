<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Fragmento;
use Illuminate\Support\Collection;

/**
 * Buscador léxico BM25 de EduMentor RAG.
 * - Mantiene el filtro por curso, material publicado y versión lista.
 * - Pondera términos de la pregunta y penaliza portada/bibliografía.
 * - No utiliza embeddings ni servicios externos (100% compatible con hosting compartido).
 */
class LexicalRetriever
{
    private array $stop = [
        'para', 'como', 'esta', 'este', 'estos', 'estas', 'sobre', 'desde',
        'entre', 'donde', 'cual', 'cuales', 'porque', 'cuanto', 'tiene',
        'tienen', 'hacer', 'hace', 'ser', 'son', 'los', 'las', 'del', 'una',
        'uno', 'por', 'con', 'que', 'cuando', 'de', 'la', 'el', 'en', 'un',
        'se', 'al', 'mas', 'muy', 'sin', 'sus', 'fue', 'era', 'han', 'hay',
        'puede', 'pueden', 'debe', 'deben', 'durante', 'segun', 'mediante',
        'aquellos', 'aquellas', 'tambien', 'cada', 'importante', 'explica',
        'explicar', 'definir', 'significa', 'significado', 'dime',
    ];

    private function normalize(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');
        $text = strtr($text, [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o',
            'ú' => 'u', 'ü' => 'u',
        ]);

        return preg_replace('/(?<=\d)[,.](?=\d{3}(?:\D|$))/u', '', $text) ?? $text;
    }

    /** @return list<string> */
    private function tokens(string $text): array
    {
        preg_match_all('/[\p{L}\p{N}]{3,}/u', $this->normalize($text), $matches);
        $out = [];
        foreach ($matches[0] ?? [] as $word) {
            if (in_array($word, $this->stop, true)) {
                continue;
            }
            if (mb_strlen($word, 'UTF-8') > 5 && str_ends_with($word, 's')) {
                $word = mb_substr($word, 0, -1, 'UTF-8');
            }
            $out[] = $word;
        }

        return $out;
    }

    /**
     * Devuelve los términos significativos normalizados de una consulta.
     *
     * @return list<string>
     */
    public function queryTerms(string $question): array
    {
        return array_values(array_unique($this->tokens($question)));
    }

    /**
     * Resalta de forma segura (HTML escapado) los términos coincidentes en un extracto.
     */
    public function highlightEvidence(string $text, string $question): string
    {
        $terms = $this->queryTerms($question);
        $escaped = e($text);
        if ($terms === []) {
            return $escaped;
        }

        $termSet = array_fill_keys($terms, true);

        return preg_replace_callback('/[\p{L}\p{N}]{3,}/u', function (array $m) use ($termSet): string {
            $token = $this->normalize($m[0]);
            $stem = (mb_strlen($token, 'UTF-8') > 5 && str_ends_with($token, 's'))
                ? mb_substr($token, 0, -1, 'UTF-8')
                : $token;

            if (isset($termSet[$token]) || isset($termSet[$stem])) {
                return '<mark class="hl">'.$m[0].'</mark>';
            }

            return $m[0];
        }, $escaped) ?? $escaped;
    }

    private function editorialPenalty(string $text): float
    {
        $start = mb_substr($this->normalize($text), 0, 750, 'UTF-8');
        $text = $this->normalize($text);

        if (str_contains($start, 'dossier academico')
            || str_contains($start, 'recorrido de aprendizaje')
            || str_contains($start, 'indice general')
            || str_contains($start, 'tabla de contenido')) {
            return 0.08;
        }

        if (str_contains($start, 'bibliografia') || str_contains($start, 'referencias bibliograficas')) {
            return 0.10;
        }

        $references = 0;
        foreach (['o’reilly', "o'reilly", 'rfc 9110', 'fielding', 'disertacion doctoral',
            'university of california', 'springer', 'addison-wesley'] as $marker) {
            if (str_contains($text, $marker)) {
                $references++;
            }
        }
        if ($references >= 2) {
            return 0.12;
        }

        if (str_contains($start, 'banco de preguntas') || str_contains($start, 'prueba negativa')) {
            return 0.25;
        }

        return 1.0;
    }

    /**
     * Puntúa una lista de textos sin tocar la base de datos.
     *
     * @param  list<string>  $texts
     * @return list<float>
     */
    public function scoreTexts(array $texts, string $question): array
    {
        $terms = array_values(array_unique($this->tokens($question)));
        if ($terms === [] || $texts === []) {
            return array_fill(0, count($texts), 0.0);
        }

        $tokenized = array_map(fn (string $text) => $this->tokens($text), $texts);
        $n = count($texts);
        $avgLength = max(1.0, array_sum(array_map('count', $tokenized)) / $n);
        $df = array_fill_keys($terms, 0);
        foreach ($tokenized as $words) {
            $present = array_fill_keys($words, true);
            foreach ($terms as $term) {
                if (isset($present[$term])) {
                    ++$df[$term];
                }
            }
        }

        $domainWords = ['sistema', 'distribuido', 'edumentor', 'rag', 'aplicacion', 'curso', 'material'];
        $weights = [];
        foreach ($terms as $term) {
            if ($df[$term] === 0) {
                continue;
            }
            $idf = log(1.0 + ($n - $df[$term] + 0.5) / ($df[$term] + 0.5));
            $weight = $idf;
            if (count($terms) >= 3 && in_array($term, $domainWords, true)) {
                $weight *= 0.18;
            } elseif (mb_strlen($term, 'UTF-8') >= 10) {
                $weight *= 1.8;
            }
            $weights[$term] = $weight;
        }

        if ($weights === []) {
            return array_fill(0, $n, 0.0);
        }
        $weightSum = array_sum($weights);
        $numeric = array_values(array_filter($terms, 'ctype_digit'));
        $scores = [];

        foreach ($tokenized as $i => $words) {
            $frequency = array_count_values($words);
            foreach ($numeric as $number) {
                if (! isset($frequency[$number])) {
                    $scores[] = 0.0;
                    continue 2;
                }
            }

            $bm25 = 0.0;
            $matchedWeight = 0.0;
            $matchedTerms = 0;
            $specificMatch = false;
            $length = max(1, count($words));

            foreach ($weights as $term => $weight) {
                $termStr = (string) $term;
                $tf = $frequency[$term] ?? 0;
                if ($tf === 0) {
                    continue;
                }
                ++$matchedTerms;
                $matchedWeight += $weight;
                if (mb_strlen($termStr, 'UTF-8') >= 10 && ! in_array($termStr, $domainWords, true)) {
                    $specificMatch = true;
                }
                $k1 = 1.2;
                $b = 0.75;
                $bm25 += $weight * ($tf * ($k1 + 1.0)) /
                    ($tf + $k1 * (1.0 - $b + $b * $length / $avgLength));
            }

            if ($matchedTerms === 0) {
                $scores[] = 0.0;
                continue;
            }
            $coverage = $matchedWeight / max(0.0001, $weightSum);
            $score = $bm25 * (0.30 + 0.70 * $coverage);
            if ($specificMatch) {
                $score *= 1.5;
            }
            if (count($weights) >= 3 && $matchedTerms === 1) {
                $score *= 0.35;
            }
            $score *= $this->editorialPenalty($texts[$i]);
            $scores[] = $score;
        }

        return $scores;
    }

    public function search(int $cursoId, string $pregunta, int $limit = 4): Collection
    {
        // Seguridad: solo fragmentos listos de materiales publicados del curso solicitado.
        $docs = Fragmento::query()->with('version.material')
            ->whereHas('version', fn ($q) => $q->where('estado_procesamiento', 'listo')
                ->whereHas('material', fn ($m) => $m->where('curso_id', $cursoId)
                    ->where('estado', 'publicado')))
            ->orderByDesc('id')->limit(600)->get()->values();

        if ($docs->isEmpty()) {
            return collect();
        }

        $scores = $this->scoreTexts($docs->map(fn ($doc) => (string) $doc->texto)->all(), $pregunta);

        return $docs->map(function ($fragment, $i) use ($scores) {
            $fragment->relevance_score = $scores[$i] ?? 0.0;

            return $fragment;
        })->filter(fn ($fragment) => $fragment->relevance_score > 0)
            ->sortByDesc('relevance_score')
            ->take(max(1, min(8, $limit)))
            ->values();
    }
}
