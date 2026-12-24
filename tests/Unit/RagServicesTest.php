<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\DocumentIndexer;
use App\Services\LexicalRetriever;
use PHPUnit\Framework\TestCase;

class RagServicesTest extends TestCase
{
    public function test_document_indexer_splits_chunks_with_35_word_overlap(): void
    {
        $indexer = new DocumentIndexer();
        $words = array_map(fn (int $i) => 'palabra'.str_pad((string) $i, 3, '0', STR_PAD_LEFT), range(1, 240));
        $chunks = $indexer->chunks(implode(' ', $words));

        $this->assertCount(2, $chunks);
        $c1 = explode(' ', $chunks[0]);
        $c2 = explode(' ', $chunks[1]);
        $this->assertCount(180, $c1);
        $this->assertSame(array_slice($c1, -35), array_slice($c2, 0, 35));
    }

    public function test_lexical_retriever_ranks_technical_content_above_bibliography_and_escapes_html(): void
    {
        $retriever = new LexicalRetriever();
        $texts = [
            'Bibliografía y referencias bibliográficas: Fielding, University of California, O’Reilly, RFC 9110 microservicios.',
            'Los microservicios permiten despliegue independiente y escalamiento aislado por servicio en sistemas distribuidos.',
        ];
        $scores = $retriever->scoreTexts($texts, '¿Qué ventaja tienen los microservicios en el despliegue?');

        $this->assertGreaterThan($scores[0], $scores[1]);

        $safe = $retriever->highlightEvidence('<script>alert(1)</script> microservicios distribuidos', 'microservicios');
        $this->assertStringNotContainsString('<script>', $safe);
        $this->assertStringContainsString('<mark class="hl">microservicios</mark>', $safe);
    }
}
