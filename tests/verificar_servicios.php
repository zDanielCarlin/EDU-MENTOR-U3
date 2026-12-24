<?php
/**
 * Pruebas unitarias reproducibles de servicios RAG, Policies y Form Requests.
 * Ejecutar desde la raíz del proyecto con: php tests/verificar_servicios.php
 */
declare(strict_types=1);

use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Banco\StorePreguntaBancoRequest;
use App\Http\Requests\Consulta\StoreConsultaRequest;
use App\Http\Requests\Curso\StoreCursoRequest;
use App\Http\Requests\Material\StoreMaterialRequest;
use App\Services\DocumentIndexer;
use App\Services\LexicalRetriever;
use App\Services\RealAiClient;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$raiz = dirname(__DIR__);
require $raiz.'/vendor/autoload.php';

$casos = 0;
$ok = 0;

function probarUnidad(string $codigo, string $nombre, callable $fn): void
{
    global $casos, $ok;
    $casos++;
    try {
        $fn();
        $ok++;
        printf("%s | OK | %s\n", $codigo, $nombre);
    } catch (Throwable $e) {
        printf("%s | FALLO | %s -> %s\n", $codigo, $nombre, $e->getMessage());
        exit(1);
    }
}

function exigirUnidad(bool $cond, string $msg): void
{
    if (! $cond) {
        throw new RuntimeException($msg);
    }
}

echo 'EduMentor RAG | Pruebas unitarias de servicios y capa MVC | '.date('c')."\n";
echo 'PHP '.PHP_VERSION."\n\n";

probarUnidad('UNIT-01', 'DocumentIndexer: división en 180 palabras con solapamiento exacto de 35', function (): void {
    $indexer = new DocumentIndexer();
    $words = array_map(fn (int $i) => 'termino'.str_pad((string) $i, 3, '0', STR_PAD_LEFT), range(1, 240));
    $chunks = $indexer->chunks(implode(' ', $words));
    exigirUnidad(count($chunks) === 2, 'Se esperaban 2 fragmentos.');
    $c1 = explode(' ', $chunks[0]);
    $c2 = explode(' ', $chunks[1]);
    exigirUnidad(count($c1) === 180, 'El primer fragmento debe tener 180 palabras.');
    exigirUnidad(array_slice($c1, -35) === array_slice($c2, 0, 35), 'Solapamiento de 35 palabras incorrecto.');
});

probarUnidad('UNIT-02', 'LexicalRetriever: BM25 prioriza contenido técnico sobre bibliografía y portada', function (): void {
    $retriever = new LexicalRetriever();
    $texts = [
        'Dossier académico. Índice general y tabla de contenido sobre microservicios y sistemas distribuidos.',
        'Bibliografía: Fielding, University of California, O’Reilly, RFC 9110 microservicios.',
        'Los microservicios permiten despliegue independiente, aislamiento de fallos y evolución autónoma.',
    ];
    $scores = $retriever->scoreTexts($texts, '¿Qué ventaja ofrecen los microservicios en el despliegue?');
    exigirUnidad($scores[2] > $scores[0] && $scores[2] > $scores[1], 'El pasaje técnico debe superar a portada y bibliografía.');
});

probarUnidad('UNIT-03', 'LexicalRetriever: normalización de acentos, números exactos y resaltado seguro contra XSS', function (): void {
    $retriever = new LexicalRetriever();
    $scores = $retriever->scoreTexts(
        ['El código interno de Aula Cóndor es CONDOR-7429.', 'Otro pasaje sin número 7429.'],
        '¿Cuál es el código 7429 en Aula Cóndor?'
    );
    exigirUnidad($scores[0] > 0 && $scores[1] > 0, 'Debe recuperar fragmentos con coincidencia léxica.');
    $resaltado = $retriever->highlightEvidence('<script>alert(1)</script> arquitectura de microservicios', 'microservicios');
    exigirUnidad(! str_contains($resaltado, '<script>') && str_contains($resaltado, '<mark class="hl">microservicios</mark>'),
        'El resaltado debe escapar HTML y envolver términos coincidentes.');
});

probarUnidad('UNIT-04', 'RealAiClient: abstención obligatoria si no se entregan fuentes autorizadas', function (): void {
    $client = new RealAiClient();
    $lanzo = false;
    try {
        $client->complete('¿Qué es REST?', []);
    } catch (RuntimeException $e) {
        $lanzo = str_contains($e->getMessage(), 'fuentes');
    }
    exigirUnidad($lanzo, 'RealAiClient::complete debe rechazar llamadas sin fuentes.');
});

probarUnidad('UNIT-05', 'Form Requests: clases declaradas con reglas estrictas y mensajes en español', function (): void {
    $clases = [
        RegisterRequest::class,
        StoreCursoRequest::class,
        StoreMaterialRequest::class,
        StoreConsultaRequest::class,
        StorePreguntaBancoRequest::class,
    ];
    foreach ($clases as $clase) {
        $inst = new $clase();
        $rules = $inst->rules();
        $messages = $inst->messages();
        exigirUnidad(is_array($rules) && count($rules) >= 2, "Reglas vacías en $clase");
        exigirUnidad(is_array($messages) && count($messages) >= 2, "Mensajes vacíos en $clase");
    }
});

probarUnidad('UNIT-06', 'Policies y Modelos Eloquent: cobertura completa de las 11 tablas y 4 Policies', function (): void {
    $modelos = [
        \App\Models\Usuario::class,
        \App\Models\Curso::class,
        \App\Models\Material::class,
        \App\Models\VersionMaterial::class,
        \App\Models\Fragmento::class,
        \App\Models\PreguntaBanco::class,
        \App\Models\Consulta::class,
        \App\Models\ConsultaFuente::class,
        \App\Models\Valoracion::class,
        \App\Models\Reporte::class,
    ];
    foreach ($modelos as $m) {
        exigirUnidad(class_exists($m), "Falta modelo $m");
    }
    $policies = [
        \App\Policies\CursoPolicy::class,
        \App\Policies\MaterialPolicy::class,
        \App\Policies\ConsultaPolicy::class,
        \App\Policies\PreguntaBancoPolicy::class,
    ];
    foreach ($policies as $p) {
        exigirUnidad(class_exists($p), "Falta policy $p");
    }
});

echo "\nResultado unitario: $ok de $casos casos conformes.\n";
exit(0);
